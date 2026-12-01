<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DocumentRequestController extends Controller
{
    /**
     * Display a view-only list of document requests and tracking for the student.
     */
    public function index()
    {
        $user = Auth::user();
        $student = $user->studentProfile
            ?? \App\Models\Student::where('user_id', $user->id)->first()
            ?? ($user->student_id_number ? \App\Models\Student::where('student_number', $user->student_id_number)->first() : null)
            ?? \App\Models\Student::where('guardian_email', $user->email)->first();

        if ($student && !$student->user_id) {
            $student->update(['user_id' => $user->id]);
        }

        if (!$student) {
            return back()->with('error', 'Student profile not linked to this account.');
        }

        $requests = DocumentRequest::with(['documentType', 'payment'])
            ->where('student_id', $student->id)
            ->latest()
            ->paginate(10);

        $documentTypes = DocumentType::where('is_active', true)->get();
        $latestRequest = DocumentRequest::with(['documentType', 'payment'])
            ->where('student_id', $student->id)
            ->latest()
            ->first();

        return view('student.documents.index', compact('student', 'requests', 'documentTypes', 'latestRequest'));
    }

    /**
     * Students cannot create requests directly; redirect to index with an advisory.
     */
    public function create()
    {
        return redirect()->route('student.documents.index')
            ->with('info', 'Document requests must be submitted by your parent or guardian through the Parent Portal or at the Registrar Office.');
    }

    /**
     * Prevent direct submission by students.
     */
    public function store(Request $request)
    {
        return redirect()->route('student.documents.index')
            ->with('error', 'Document requests must be submitted by your parent or guardian through the Parent Portal.');
    }
}
