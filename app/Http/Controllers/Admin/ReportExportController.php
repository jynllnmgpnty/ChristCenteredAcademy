<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReportExportController extends Controller
{
    public function exportStudents()
    {
        $fileName = 'CCA_Students_List_' . date('Y-m-d') . '.csv';
        $students = \App\Models\Student::all();

        $sanitizeRow = function (array $row): array {
            return array_map([$this, 'sanitizeForCsv'], $row);
        };

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Student Number', 'LRN', 'First Name', 'Middle Name', 'Last Name', 'Grade Level', 'Status', 'Guardian', 'Contact'];

        $callback = function() use($columns, $students, $sanitizeRow) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $sanitizeRow($columns));

            foreach($students as $student) {
                fputcsv($file, $sanitizeRow([
                    $student->student_number,
                    $student->lrn,
                    $student->first_name,
                    $student->middle_name,
                    $student->last_name,
                    $student->grade_level,
                    ucfirst($student->enrollment_status),
                    $student->guardian_name,
                    $student->guardian_phone
                ]));
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPayments()
    {
        $fileName = 'CCA_Payments_Record_' . date('Y-m-d') . '.csv';
        $payments = \App\Models\Payment::with(['student', 'studentFee.feeStructure'])->latest()->get();

        $sanitizeRow = function (array $row): array {
            return array_map([$this, 'sanitizeForCsv'], $row);
        };

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Date', 'OR Number', 'Student Name', 'ID Number', 'Fee Category', 'Amount (PHP)', 'Method', 'Remarks'];

        $callback = function() use($columns, $payments, $sanitizeRow) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $sanitizeRow($columns));

            foreach($payments as $payment) {
                fputcsv($file, $sanitizeRow([
                    $payment->payment_date->format('Y-m-d'),
                    $payment->or_number,
                    $payment->student->last_name . ', ' . $payment->student->first_name,
                    $payment->student->student_number,
                    $payment->studentFee->feeStructure->name ?? 'N/A',
                    $payment->amount,
                    ucfirst($payment->payment_method),
                    $payment->remarks
                ]));
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportDocuments()
    {
        $fileName = 'CCA_Document_Requests_' . date('Y-m-d') . '.csv';
        $requests = \App\Models\DocumentRequest::with(['student', 'documentType'])->latest()->get();

        $sanitizeRow = function (array $row): array {
            return array_map([$this, 'sanitizeForCsv'], $row);
        };

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Date Requested', 'Student Number', 'Student Name', 'Document Type', 'Purpose', 'Quantity', 'Fee Amount (PHP)', 'Payment Status', 'Request Status'];

        $callback = function() use($columns, $requests, $sanitizeRow) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $sanitizeRow($columns));

            foreach($requests as $request) {
                fputcsv($file, $sanitizeRow([
                    $request->created_at->format('Y-m-d H:i:s'),
                    $request->student->student_number,
                    $request->student->last_name . ', ' . $request->student->first_name,
                    $request->documentType?->name ?? 'Official Document',
                    $request->purpose,
                    $request->quantity,
                    $request->fee_amount,
                    $request->is_paid ? 'Paid' : 'Unpaid',
                    ucfirst($request->status)
                ]));
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportChatbotLogs()
    {
        $fileName = 'CCA_Chatbot_Logs_' . date('Y-m-d') . '.csv';
        $logs = \App\Models\ChatbotLog::with('user')->latest()->get();

        $sanitizeRow = function (array $row): array {
            return array_map([$this, 'sanitizeForCsv'], $row);
        };

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Date', 'User', 'User Message', 'Detected Intent', 'Bot Response', 'Resolved'];

        $callback = function() use($columns, $logs, $sanitizeRow) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $sanitizeRow($columns));

            foreach($logs as $log) {
                fputcsv($file, $sanitizeRow([
                    $log->created_at->format('Y-m-d H:i:s'),
                    $log->user ? $log->user->name : 'Guest',
                    $log->user_message,
                    $log->intent,
                    $log->bot_response,
                    $log->is_resolved ? 'Yes' : 'No'
                ]));
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function sanitizeForCsv($value): string
    {
        $string = is_null($value) ? '' : (string) $value;
        if ($string !== '' && in_array($string[0], ['=', '+', '-', '@'], true)) {
            return "'" . $string;
        }

        return $string;
    }
}
