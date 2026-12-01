<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\ParentRecord;
use App\Models\PaymentChannel;
use App\Services\DocumentRequestPredictionService;
use App\Services\DocumentWorkingDayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DocumentController extends Controller
{
    protected DocumentWorkingDayService $workingDayService;
    protected DocumentRequestPredictionService $predictionService;

    public function __construct(
        DocumentWorkingDayService $workingDayService,
        DocumentRequestPredictionService $predictionService
    ) {
        $this->workingDayService = $workingDayService;
        $this->predictionService = $predictionService;
    }

    public function index(Request $request)
    {
        $parent = $request->attributes->get('parent');

        $students = $parent->students->sortBy('last_name')->values();
        $selectedStudentId = $request->query('student_id') ?? $students->first()?->id;

        $paymentChannels = PaymentChannel::getChannelsMap();

        if (!$selectedStudentId) {
            return view('parent.documents.index', [
                'students' => $students,
                'student' => null,
                'requests' => collect(),
                'documentTypes' => collect(),
                'latestRequest' => null,
                'noClassDates' => [],
                'paymentChannels' => $paymentChannels,
            ]);
        }

        $student = $students->firstWhere('id', (int) $selectedStudentId);
        if (!$student) {
            abort(403);
        }

        $requests = DocumentRequest::with(['documentType', 'payment'])
            ->where('student_id', $student->id)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $documentTypes = DocumentType::where('is_active', true)->orderBy('name')->get();
        $latestRequest = DocumentRequest::with(['documentType', 'payment'])
            ->where('student_id', $student->id)
            ->latest()
            ->first();

        // Get all no-class and holiday calendar dates for the date picker
        $noClassEvents = CalendarEvent::where('is_no_class', true)
            ->orWhere('type', 'holiday')
            ->get();

        $noClassDates = [];
        foreach ($noClassEvents as $event) {
            if ($event->start_date) {
                $cur = $event->start_date->copy();
                $end = $event->end_date ? $event->end_date->copy() : $cur;
                while ($cur->lte($end)) {
                    $noClassDates[] = [
                        'date' => $cur->format('Y-m-d'),
                        'title' => $event->title,
                    ];
                    $cur->addDay();
                }
            }
        }

        $unsettledBalance = $student ? $student->getUnsettledFeesBalance() : 0.0;
        $hasUnsettledFees = $unsettledBalance > 0;

        return view('parent.documents.index', compact('students', 'student', 'requests', 'documentTypes', 'latestRequest', 'noClassDates', 'paymentChannels', 'unsettledBalance', 'hasUnsettledFees'));
    }

    public function store(Request $request)
    {
        $parent = $request->attributes->get('parent');

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'document_type_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('document_types', 'id')->where('is_active', true),
            ],
            'purpose' => 'required|string|max:255',
            'quantity' => 'nullable|integer|min:1|max:5',
            'appointment_date' => 'nullable|date',
            'appointment_time' => 'nullable|string|max:100',
        ]);

        $student = $parent->students->firstWhere('id', (int) $validated['student_id']);
        if (!$student) {
            abort(403);
        }

        $documentType = DocumentType::where('is_active', true)->findOrFail($validated['document_type_id']);

        // Financial Clearance Check: Report Cards (SF9 / Form 138) cannot be requested if student has unsettled school fees
        if ($documentType->isReportCard()) {
            $unsettledBalance = $student->getUnsettledFeesBalance();
            if ($unsettledBalance > 0) {
                $formattedBalance = number_format($unsettledBalance, 2);
                return back()
                    ->withErrors([
                        'document_type_id' => "Cannot request {$documentType->name}. {$student->first_name} has an outstanding unsettled school fee balance of ₱{$formattedBalance}. Please settle all outstanding balances at the Cashier before requesting official report cards.",
                    ])
                    ->with('error', "Cannot request {$documentType->name}: {$student->first_name} has an outstanding unsettled balance of ₱{$formattedBalance}. Please settle school fees at the Cashier first.")
                    ->withInput();
            }
        }

        $processingDays = max(1, (int) ($documentType->processing_days ?? 1));

        // Use centralized working-day service to compute earliest claiming date
        $calcDate = $this->workingDayService->addWorkingDays(now(), $processingDays);

        // Fetch school calendar holidays and no-class dates for specific error message
        $noClassEvents = $this->workingDayService->getHolidayEvents();

        // Validate appointment date against weekends, turnaround working days, and School Calendar Holidays
        if (!empty($validated['appointment_date'])) {
            $date = Carbon::parse($validated['appointment_date'])->startOfDay();

            if ($date->isWeekend()) {
                return back()->withErrors(['appointment_date' => 'Physical claim appointments cannot be scheduled on weekends (Saturdays or Sundays). The school office is closed.'])->withInput();
            }

            if ($date->lt($calcDate)) {
                $daysText = $processingDays === 1 ? '1 working day' : "{$processingDays} working days";
                return back()->withErrors([
                    'appointment_date' => "This document requires {$daysText} to process. The earliest claim date you can select is {$calcDate->format('M d, Y')}."
                ])->withInput();
            }

            $holidayOrNoClass = $noClassEvents->first(function ($event) use ($date) {
                $start = $event->start_date ? Carbon::parse($event->start_date)->startOfDay() : null;
                $end = $event->end_date ? Carbon::parse($event->end_date)->startOfDay() : $start;
                return $start && $date->gte($start) && $date->lte($end);
            });

            if ($holidayOrNoClass) {
                return back()->withErrors([
                    'appointment_date' => "Appointments cannot be scheduled on {$date->format('M d, Y')} because of '{$holidayOrNoClass->title}' (School Holiday / No Classes)."
                ])->withInput();
            }
        }

        $appointmentDate = !empty($validated['appointment_date']) ? $validated['appointment_date'] : null;
        $appointmentTime = !empty($validated['appointment_time']) ? $validated['appointment_time'] : null;
        $appointmentRemarks = $appointmentDate
            ? 'Physical Claim Appointment: ' . Carbon::parse($appointmentDate)->format('M d, Y') . ($appointmentTime ? ' (' . $appointmentTime . ')' : '')
            : null;

        $quantity = (int) ($validated['quantity'] ?? 1);
        $totalFee = round((float) $documentType->fee_amount * $quantity, 2);

        $docRequest = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $documentType->id,
            'purpose' => $validated['purpose'],
            'quantity' => $quantity,
            'fee_amount' => $totalFee,
            'payment_method' => 'cash',
            'parent_payment_reference' => null,
            'is_paid' => $totalFee <= 0,
            'appointment_date' => $appointmentDate,
            'appointment_time' => $appointmentTime,
            'remarks' => $appointmentRemarks,
            'status' => 'pending',
        ]);

        // Record predictive estimation snapshot
        $this->predictionService->recordPrediction($docRequest);

        if ($appointmentDate) {
            $docRequest->appointment_date = $appointmentDate;
            $docRequest->save();
        }

        return redirect()
            ->route('parent.documents.index', ['student_id' => $student->id])
            ->with('success', "Document request (Tracking #{$docRequest->tracking_number}) submitted successfully.");
    }

    /**
     * Allow parents to submit a digital payment reference number for an unpaid GCash/Bank Transfer request.
     */
    public function submitPaymentReference(Request $request, DocumentRequest $document)
    {
        $parent = $request->attributes->get('parent');
        if (!$parent || !$parent->students->contains('id', (int) $document->student_id)) {
            abort(403);
        }

        if ($document->is_paid) {
            return redirect()
                ->route('parent.documents.index', ['student_id' => $document->student_id])
                ->with('info', 'This document request has already been marked as paid by the Cashier.');
        }

        $validated = $request->validate([
            'parent_payment_reference' => 'required|string|max:120',
        ]);

        $document->update([
            'parent_payment_reference' => trim($validated['parent_payment_reference']),
        ]);

        return redirect()
            ->route('parent.documents.index', ['student_id' => $document->student_id])
            ->with('success', "Reference number submitted for Tracking #{$document->tracking_number}. The Cashier will verify and issue your Official Receipt.");
    }
}
