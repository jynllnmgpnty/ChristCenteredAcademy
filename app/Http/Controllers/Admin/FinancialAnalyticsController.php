<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentRequest;
use App\Models\Payment;
use App\Models\StudentFee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialAnalyticsController extends Controller
{
    public function index()
    {
        // 1. Authoritative Posted Tuition & Fee Revenue
        $tuitionRevenue = (float) Payment::posted()->sum('amount');
        
        // 2. Revenue by Payment Method (strictly posted)
        $revenueByMethod = Payment::posted()
            ->select('payment_method', DB::raw('SUM(amount) as total'))
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();

        // 3. Last 6 Months Revenue Trend (strictly posted)
        $driver = DB::connection()->getDriverName();
        $monthFormat = $driver === 'sqlite'
            ? "strftime('%Y-%m', payment_date) as month"
            : "TO_CHAR(payment_date, 'YYYY-MM') as month";

        $revenueTrend = Payment::posted()
            ->select(
                DB::raw($monthFormat),
                DB::raw('SUM(amount) as total')
            )
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->take(6)
            ->pluck('total', 'month')
            ->toArray();
            
        $revenueTrend = array_reverse($revenueTrend);

        // 4. Pending Collections (Unpaid balances)
        $pendingCollections = (float) StudentFee::where('status', '!=', 'paid')->sum('balance');
        $pendingCount       = StudentFee::where('status', '!=', 'paid')->count();

        // 5. Official Documents Revenue
        $documentRevenue = (float) DocumentRequest::where('is_paid', true)->sum('fee_amount');
        if ($documentRevenue > 0) {
            $revenueByMethod['document_fees'] = $documentRevenue;
        }

        $totalRevenue = $tuitionRevenue + $documentRevenue;

        return view('admin.analytics.financial', compact(
            'totalRevenue',
            'revenueByMethod',
            'revenueTrend',
            'pendingCollections',
            'pendingCount',
            'documentRevenue'
        ));
    }
}
