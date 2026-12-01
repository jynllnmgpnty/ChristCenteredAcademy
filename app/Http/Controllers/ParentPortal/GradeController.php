<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\SubjectAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GradeController extends Controller
{
    public function index(Request $request)
    {
        $parent = $request->attributes->get('parent');

        $students = $parent->students->sortBy('last_name')->values();
        $selectedStudentId = $request->query('student_id') ?? $students->first()?->id;

        if (!$selectedStudentId) {
            return view('parent.grades.index', [
                'students' => $students,
                'student' => null,
                'gradesForYear' => collect(),
                'cardType' => 'grade_1_3',
                'gradeWord' => '',
                'teacher' => '',
                'schoolYears' => collect(),
                'selectedSchoolYearId' => null,
            ]);
        }

        $student = $students->firstWhere('id', (int) $selectedStudentId);
        if (!$student) {
            abort(403);
        }

        $allGrades = Grade::with(['subject', 'schoolYear', 'encoder'])
            ->where('student_id', $student->id)
            ->orderBy('school_year_id', 'desc')
            ->get();

        $schoolYears = $allGrades->pluck('schoolYear')->unique('id')->filter()->values();
        $activeSyId = \App\Models\SchoolYear::where('is_current', true)->value('id');
        $selectedSchoolYearId = (int) ($request->query('school_year_id') ?: ($student->school_year_id ?: ($activeSyId ?: $schoolYears->first()?->id)));

        // Real financial clearance check — query StudentFee for outstanding balance in the targeted term
        $outstandingBalance = \App\Models\StudentFee::where('student_id', $student->id)
            ->when($selectedSchoolYearId, fn($q) => $q->where('school_year_id', $selectedSchoolYearId))
            ->where('balance', '>', 0)
            ->sum('balance');

        if ($outstandingBalance > 0) {
            return view('parent.grades.locked', compact('students', 'student', 'outstandingBalance'));
        }

        $student->load(['schoolYear', 'grades.subject']);

        // Determine effective grade level for the selected school year from enrollments
        $targetEnrollment = $student->enrollments()->where('school_year_id', $selectedSchoolYearId)->first();
        $effectiveGradeLevel = $targetEnrollment?->grade_level ?: $student->grade_level;

        // Find teacher / class adviser for this grade level in targeted school year
        $teacher = SubjectAssignment::where('grade_level', $effectiveGradeLevel)
            ->when($selectedSchoolYearId, fn($q) => $q->where('school_year_id', $selectedSchoolYearId))
            ->with('teacher')
            ->first()?->teacher?->name;

        // Determine grade card type: kindergarten, grade_1, grade_2_3, or intermediate (Grades 4-6)
        $gradeRaw = strtolower(trim($effectiveGradeLevel ?? ''));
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
        $gradeWord = $gradeWords[$gradeRaw] ?? ucfirst($effectiveGradeLevel ?? '');

        $gradesForYear = $allGrades;
        if ($selectedSchoolYearId) {
            $gradesForYear = $allGrades->where('school_year_id', (int) $selectedSchoolYearId);
        }

        return view('parent.grades.index', compact(
            'students',
            'student',
            'teacher',
            'cardType',
            'gradeWord',
            'schoolYears',
            'selectedSchoolYearId',
            'gradesForYear'
        ));
    }
}
