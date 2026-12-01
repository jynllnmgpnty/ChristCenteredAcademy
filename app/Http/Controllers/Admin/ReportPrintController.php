<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentRequest;
use App\Models\Student;
use App\Models\SubjectAssignment;
use Illuminate\Http\Request;

class ReportPrintController extends Controller
{
    public function printReportCard(Request $request, Student $student)
    {
        $targetSyId = $request->query('school_year_id', $student->school_year_id);

        $student->load([
            'schoolYear',
            'grades' => function ($gq) use ($targetSyId) {
                if ($targetSyId && $targetSyId !== 'all') {
                    $gq->where('school_year_id', $targetSyId);
                }
                $gq->with('subject');
            }
        ]);
        
        // Group grades by subject
        $gradesBySubject = $student->grades->groupBy('subject_id');

        // Find teacher / class adviser for this grade level
        $teacher = SubjectAssignment::where('grade_level', $student->grade_level)
            ->with('teacher')
            ->first()?->teacher?->name;

        // Determine grade card type: kindergarten, grade_1, grade_2_3, or intermediate (Grades 4-6)
        $gradeRaw = strtolower(trim($student->grade_level ?? ''));
        $requestedType = $request->query('card_type');

        if ($requestedType && in_array($requestedType, ['kindergarten', 'grade_1', 'grade_2_3', 'intermediate'])) {
            $cardType = $requestedType;
        } elseif (str_contains($gradeRaw, 'kinder') || str_contains($gradeRaw, 'nursery')) {
            $cardType = 'kindergarten';
        } elseif (str_contains($gradeRaw, '1') || str_contains($gradeRaw, 'one')) {
            $cardType = 'grade_1';
        } elseif (
            str_contains($gradeRaw, '2') || str_contains($gradeRaw, 'two') ||
            str_contains($gradeRaw, '3') || str_contains($gradeRaw, 'three')
        ) {
            $cardType = 'grade_2_3';
        } else {
            $cardType = 'intermediate';
        }

        // Convert grade number to written text (e.g. "Grade 1" -> "One", "Grade 4" -> "Four")
        $gradeWords = [
            'kindergarten' => 'Kindergarten',
            'nursery'      => 'Nursery',
            'grade 1'      => 'One',
            'grade 2'      => 'Two',
            'grade 3'      => 'Three',
            'grade 4'      => 'Four',
            'grade 5'      => 'Five',
            'grade 6'      => 'Six',
            'grade 7'      => 'Seven',
            'grade 8'      => 'Eight',
            'grade 9'      => 'Nine',
            'grade 10'     => 'Ten',
        ];
        $gradeWord = $gradeWords[$gradeRaw] ?? ucfirst($student->grade_level ?? '');

        return view('admin.reports.report_card', compact('student', 'gradesBySubject', 'teacher', 'cardType', 'gradeWord'));
    }

    public function printCertificate(DocumentRequest $documentRequest)
    {
        $documentRequest->load([
            'student.schoolYear',
            'student.enrollments.schoolYear',
            'student.parents',
            'student.grades.subject',
            'student.grades.schoolYear',
            'documentType',
            'payment',
            'processedBy',
        ]);

        if (!$documentRequest->isPrintable()) {
            return redirect()
                ->route('admin.documents.index')
                ->with('error', 'Printing is restricted until the document fee is paid through the Cashier and status is Processing, Ready, or Released.');
        }

        $schoolYearName = $documentRequest->student?->schoolYear?->name
            ?: \App\Models\SchoolYear::where('is_current', true)->value('name')
            ?: date('Y') . '–' . (date('Y') + 1);

        return view('admin.reports.certificate', compact('documentRequest', 'schoolYearName'));
    }
}
