<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashierClosing;
use App\Models\CashierClosingDenomination;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashierClosingController extends Controller
{
    // Standard Philippine peso denominations
    private const DENOMINATIONS = [
        '1000' => 1000,
        '500'  => 500,
        '200'  => 200,
        '100'  => 100,
        '50'   => 50,
        '20'   => 20,
        '10'   => 10,
        '5'    => 5,
        '1'    => 1,
        '0.25' => 0.25,
    ];

    public function index(Request $request)
    {
        $schoolYearId = $request->input('school_year_id') ?: SchoolYear::where('is_current', true)->value('id');

        $closings = CashierClosing::with(['cashier', 'approver', 'schoolYear'])
            ->when($schoolYearId, fn($q) => $q->where('school_year_id', $schoolYearId))
            ->orderBy('closing_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        return view('admin.cashier.index', compact('closings', 'schoolYears', 'schoolYearId'));
    }

    public function create(Request $request)
    {
        $closingDate = $request->input('date', today()->toDateString());
        $schoolYearId = SchoolYear::where('is_current', true)->value('id');

        // Check if this cashier already has an open/pending closing for today
        $existing = CashierClosing::where('cashier_id', Auth::id())
            ->where('closing_date', $closingDate)
            ->where('status', CashierClosing::STATUS_PENDING)
            ->first();

        if ($existing) {
            return redirect()->route('admin.cashier.show', $existing)
                ->with('info', 'You already have an open daily closing for today. Please complete or discard it before starting a new one.');
        }

        // Pull today's posted transactions for this cashier
        $todayPayments = Payment::with(['student', 'allocations.studentFee.feeStructure'])
            ->where('status', Payment::STATUS_POSTED)
            ->whereDate('payment_date', $closingDate)
            ->get();

        $cashCollections    = (float) $todayPayments->where('payment_method', 'cash')->sum('amount');
        $gcashCollections   = (float) $todayPayments->where('payment_method', 'gcash')->sum('amount');
        $bankCollections    = (float) $todayPayments->where('payment_method', 'bank_transfer')->sum('amount');
        $checkCollections   = (float) $todayPayments->where('payment_method', 'check')->sum('amount');
        $grossCollections   = $cashCollections + $gcashCollections + $bankCollections + $checkCollections;

        $denominations = self::DENOMINATIONS;

        return view('admin.cashier.create', compact(
            'closingDate',
            'schoolYearId',
            'todayPayments',
            'cashCollections',
            'gcashCollections',
            'bankCollections',
            'checkCollections',
            'grossCollections',
            'denominations'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'closing_date'    => 'required|date',
            'school_year_id'  => 'required|exists:school_years,id',
            'opening_float'   => 'required|numeric|min:0',
            'actual_cash_counted' => 'required|numeric|min:0',
            'notes'           => 'nullable|string|max:1000',
            'denominations'   => 'nullable|array',
            'denominations.*.denomination' => 'required|string',
            'denominations.*.quantity'     => 'required|integer|min:0',
        ]);

        $closingDate = $validated['closing_date'];

        // Compute system-expected collections from ledger
        $todayPayments = Payment::where('status', Payment::STATUS_POSTED)
            ->whereDate('payment_date', $closingDate)
            ->get();

        $cashCollections  = (float) $todayPayments->where('payment_method', 'cash')->sum('amount');
        $gcashCollections = (float) $todayPayments->where('payment_method', 'gcash')->sum('amount');
        $bankCollections  = (float) $todayPayments->where('payment_method', 'bank_transfer')->sum('amount');
        $checkCollections = (float) $todayPayments->where('payment_method', 'check')->sum('amount');
        $grossCollections = $cashCollections + $gcashCollections + $bankCollections + $checkCollections;

        $openingFloat = (float) $validated['opening_float'];
        $actualCash   = (float) $validated['actual_cash_counted'];

        // Cash variance: actual counted vs (opening float + cash collections)
        $expectedPhysicalCash = round($openingFloat + $cashCollections, 2);
        $cashVariance = round($actualCash - $expectedPhysicalCash, 2);

        $status = abs($cashVariance) <= 0.01
            ? CashierClosing::STATUS_PENDING
            : CashierClosing::STATUS_DISCREPANT;

        $closing = DB::transaction(function () use (
            $validated, $closingDate, $cashCollections, $gcashCollections,
            $bankCollections, $checkCollections, $grossCollections,
            $openingFloat, $actualCash, $cashVariance, $status
        ) {
            $closing = CashierClosing::create([
                'cashier_id'          => Auth::id(),
                'school_year_id'      => $validated['school_year_id'],
                'closing_date'        => $closingDate,
                'opening_float'       => $openingFloat,
                'gross_collections'   => $grossCollections,
                'cash_collections'    => $cashCollections,
                'gcash_collections'   => $gcashCollections,
                'bank_collections'    => $bankCollections,
                'check_collections'   => $checkCollections,
                'actual_cash_counted' => $actualCash,
                'cash_variance'       => $cashVariance,
                'status'              => $status,
                'notes'               => $validated['notes'] ?? null,
            ]);

            // Save denomination breakdown
            if (!empty($validated['denominations'])) {
                foreach ($validated['denominations'] as $denom) {
                    $qty = (int) ($denom['quantity'] ?? 0);
                    if ($qty <= 0) {
                        continue;
                    }
                    $value = (float) $denom['denomination'];
                    CashierClosingDenomination::create([
                        'cashier_closing_id' => $closing->id,
                        'denomination'       => $denom['denomination'],
                        'quantity'           => $qty,
                        'subtotal'           => round($value * $qty, 2),
                    ]);
                }
            }

            return $closing;
        });

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log('CASHIER_CLOSING_SUBMITTED', "Cashier closing submitted for {$closingDate}. Gross: ₱" . number_format($grossCollections, 2) . " | Variance: ₱" . number_format($cashVariance, 2), [
                'closing_id'        => $closing->id,
                'closing_date'      => $closingDate,
                'gross_collections' => $grossCollections,
                'cash_variance'     => $cashVariance,
                'status'            => $status,
            ]);
        }

        $message = $status === CashierClosing::STATUS_DISCREPANT
            ? "Daily closing submitted with a cash variance of ₱" . number_format(abs($cashVariance), 2) . ". Flagged for admin review."
            : "Daily closing submitted successfully. Awaiting supervisor approval.";

        return redirect()->route('admin.cashier.show', $closing)->with('success', $message);
    }

    public function show(CashierClosing $cashierClosing)
    {
        $cashierClosing->load(['cashier', 'approver', 'schoolYear', 'denominations']);

        // Pull all posted transactions for this closing date
        $transactions = Payment::with(['student', 'allocations.studentFee.feeStructure', 'processedBy'])
            ->where('status', Payment::STATUS_POSTED)
            ->whereDate('payment_date', $cashierClosing->closing_date)
            ->orderBy('id', 'asc')
            ->get();

        // Voided transactions on the same date (for reconciliation transparency)
        $voidedTransactions = Payment::with(['student', 'voidedByUser'])
            ->where('status', Payment::STATUS_VOIDED)
            ->whereDate('payment_date', $cashierClosing->closing_date)
            ->get();

        return view('admin.cashier.show', compact('cashierClosing', 'transactions', 'voidedTransactions'));
    }

    public function approve(Request $request, CashierClosing $cashierClosing)
    {
        if ($cashierClosing->cashier_id === Auth::id()) {
            throw ValidationException::withMessages([
                'approve' => 'A cashier cannot approve their own daily closing. Please have a supervisor or manager review it.',
            ]);
        }

        if ($cashierClosing->status === CashierClosing::STATUS_APPROVED) {
            return redirect()->route('admin.cashier.show', $cashierClosing)
                ->with('info', 'This closing has already been approved.');
        }

        $cashierClosing->update([
            'status'      => CashierClosing::STATUS_APPROVED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log('CASHIER_CLOSING_APPROVED', "Cashier closing #{$cashierClosing->id} for {$cashierClosing->closing_date} approved by " . Auth::user()->name . ".", [
                'closing_id'  => $cashierClosing->id,
                'approved_by' => Auth::id(),
            ]);
        }

        return redirect()->route('admin.cashier.show', $cashierClosing)
            ->with('success', 'Daily closing approved successfully.');
    }
}

