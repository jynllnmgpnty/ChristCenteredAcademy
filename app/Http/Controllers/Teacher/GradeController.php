<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\SubjectAssignment;
use App\Models\Student;
use App\Models\ClassRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\GradesImport;
use App\Exports\GradeTemplateExport;

class GradeController extends Controller
{
    public function index(Request $request)
    {
        $activeSchoolYear = \App\Models\SchoolYear::where('is_current', true)->first();
        $selectedSchoolYearId = $request->query('school_year_id');

        $assignmentsQuery = SubjectAssignment::academicOnly()
            ->with(['subject', 'schoolYear'])
            ->where('teacher_id', Auth::id());

        if ($selectedSchoolYearId) {
            $assignmentsQuery->where('school_year_id', (int) $selectedSchoolYearId);
        } elseif ($activeSchoolYear) {
            $hasActiveLoads = (clone $assignmentsQuery)->where('school_year_id', $activeSchoolYear->id)->exists();
            if ($hasActiveLoads) {
                $assignmentsQuery->where('school_year_id', $activeSchoolYear->id);
            }
        }

        $assignments = $assignmentsQuery->orderBy('grade_level')->get();

        $gradeLevels = [
            'Kindergarten',
            'Grade 1',
            'Grade 2',
            'Grade 3',
            'Grade 4',
            'Grade 5',
            'Grade 6',
        ];

        $selectedGradeLevel = $request->query('grade_level');
        $selectedAssignmentId = $request->query('assignment_id');
        $selectedAssignment = null;

        if ($selectedAssignmentId) {
            $selectedAssignment = $assignments->firstWhere('id', (int) $selectedAssignmentId);
        }

        if (!$selectedAssignment && $selectedGradeLevel) {
            $selectedAssignment = $assignments->first(function ($assignment) use ($selectedGradeLevel) {
                $assignmentGradeLevel = $assignment->grade_level ?: optional($assignment->subject)->grade_level;
                return $assignmentGradeLevel === $selectedGradeLevel;
            });
        }

        if (!$selectedAssignment) {
            $selectedAssignment = $assignments->first();
        }

        if ($selectedAssignment) {
            $selectedGradeLevel = $selectedAssignment->grade_level ?: optional($selectedAssignment->subject)->grade_level;
        } elseif (!$selectedGradeLevel) {
            $selectedGradeLevel = 'Grade 4';
        }

        $selectedQuarter = (int) $request->query('quarter', 1);
        if ($selectedQuarter < 1 || $selectedQuarter > 3) {
            $selectedQuarter = 1;
        }

        $activeTab = $request->query('tab', 'gradebook'); // 'gradebook' or 'sf9'

        // All enrolled students in this grade level for the Gradebook spreadsheet
        $allStudents = collect();
        $classRecord = null;
        $defaultPreset = 'g4-10-core';
        $existingGrades = collect();

        if ($selectedAssignment) {
            $selectedAssignment->load(['subject', 'schoolYear']);
            $allStudents = Student::enrolledInTerm($selectedAssignment->school_year_id, $selectedGradeLevel, ['enrolled', 'pending'])
                ->with('user')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get();

            $existingGrades = Grade::where('subject_id', $selectedAssignment->subject_id)
                ->where('school_year_id', $selectedAssignment->school_year_id)
                ->whereIn('student_id', $allStudents->pluck('id'))
                ->get()
                ->groupBy('student_id');

            $classRecord = ClassRecord::where('subject_assignment_id', $selectedAssignment->id)
                ->where('quarter', $selectedQuarter)
                ->first();

            $subjectName = strtolower(optional($selectedAssignment->subject)->name ?? '');
            $isKinderSection = in_array(strtolower(trim((string) $selectedGradeLevel)), ['kinder', 'kindergarten'], true);

            if ($isKinderSection) {
                $defaultPreset = 'kinder-milestones';
            } elseif (str_contains($subjectName, 'science') || str_contains($subjectName, 'math')) {
                $defaultPreset = 'g1-6-scimath';
            } elseif (str_contains($subjectName, 'tle') || str_contains($subjectName, 'epp') || str_contains($subjectName, 'mapeh') || str_contains($subjectName, 'music') || str_contains($subjectName, 'arts') || str_contains($subjectName, 'pe')) {
                $defaultPreset = 'g4-6-mapeh-epp';
            } elseif (str_contains($subjectName, 'english') || str_contains($subjectName, 'filipino') || str_contains($subjectName, 'araling') || str_contains($subjectName, 'values') || str_contains($subjectName, 'gmrc') || str_contains($subjectName, 'esp')) {
                $defaultPreset = 'g1-6-languages';
            } else {
                $defaultPreset = 'g1-6-core';
            }
        }

        // Enrolled students for this assigned section
        $students = $allStudents;

        return view('teacher.grades.index', compact(
            'assignments',
            'gradeLevels',
            'selectedGradeLevel',
            'selectedAssignment',
            'selectedQuarter',
            'activeTab',
            'allStudents',
            'students',
            'existingGrades',
            'classRecord',
            'defaultPreset'
        ));
    }

    public function encode(Request $request, SubjectAssignment $assignment)
    {
        // Ensure this teacher owns the assignment (Rule 4 Anti-IDOR)
        if ($assignment->teacher_id !== Auth::id()) {
            abort(403);
        }

        $assignment->load(['subject', 'schoolYear']);
        $gradeLevel = $assignment->grade_level ?: optional($assignment->subject)->grade_level;

        $students = Student::enrolledInTerm($assignment->school_year_id, $gradeLevel, ['enrolled', 'pending'])
            ->with('user')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $existingGrades = Grade::where('subject_id', $assignment->subject_id)
            ->where('school_year_id', $assignment->school_year_id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->groupBy('student_id');

        $selectedQuarter = (int) $request->query('quarter', 1);
        if ($selectedQuarter < 1 || $selectedQuarter > 3) {
            $selectedQuarter = 1;
        }

        $classRecord = ClassRecord::where('subject_assignment_id', $assignment->id)
            ->where('quarter', $selectedQuarter)
            ->first();

        $teacherAssignments = SubjectAssignment::where('teacher_id', Auth::id())
            ->with('subject')
            ->get();

        $subjectName = strtolower(optional($assignment->subject)->name ?? '');
        $isKinderSection = in_array(strtolower(trim((string) $gradeLevel)), ['kinder', 'kindergarten'], true);

        if ($isKinderSection) {
            $defaultPreset = 'kinder-milestones';
        } elseif (str_contains($subjectName, 'science') || str_contains($subjectName, 'math')) {
            $defaultPreset = 'g1-6-scimath';
        } elseif (str_contains($subjectName, 'tle') || str_contains($subjectName, 'epp') || str_contains($subjectName, 'mapeh') || str_contains($subjectName, 'music') || str_contains($subjectName, 'arts') || str_contains($subjectName, 'physical') || str_contains($subjectName, 'health')) {
            $defaultPreset = 'g1-6-mapeh';
        } else {
            $defaultPreset = 'g1-6-core';
        }

        return view('teacher.grades.encode', compact(
            'assignment',
            'students',
            'existingGrades',
            'selectedQuarter',
            'classRecord',
            'teacherAssignments',
            'defaultPreset'
        ));
    }

    public function saveClassRecord(Request $request, SubjectAssignment $assignment)
    {
        // Enforce object-level authorization (Rule 4 Anti-IDOR)
        if ($assignment->teacher_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'quarter' => 'required|integer|min:1|max:3',
            'preset' => 'nullable|string|max:50',
            'transmute' => 'nullable|string|in:adjusted,none',
            'components' => 'required|array',
            'scores' => 'nullable|array',
            'term_grades' => 'nullable|array',
        ]);

        $quarter = (int) $validated['quarter'];
        $gradeLevel = $assignment->grade_level ?: optional($assignment->subject)->grade_level;
        $isKinder = in_array(strtolower(trim((string) $gradeLevel)), ['kinder', 'kindergarten'], true);

        // Valid enrolled/pending students for anti-IDOR check scoped to this assignment's academic term
        $validStudentIds = Student::enrolledInTerm($assignment->school_year_id, $gradeLevel, ['enrolled', 'pending'])
            ->pluck('students.id')
            ->all();

        // 1. Save or update detailed ClassRecord (Components, Columns, HPS, Raw Scores)
        $classRecord = ClassRecord::updateOrCreate(
            [
                'subject_assignment_id' => $assignment->id,
                'quarter' => $quarter,
            ],
            [
                'preset' => $validated['preset'] ?? 'g1-6-core',
                'transmute' => $validated['transmute'] ?? 'adjusted',
                'components' => $validated['components'],
                'scores' => $validated['scores'] ?? [],
            ]
        );

        // 2. Synchronize computed Term Grades into the perimeter 'grades' table
        $termGrades = (array) ($validated['term_grades'] ?? []);
        $syncedCount = 0;

        foreach ($termGrades as $studentId => $gradeVal) {
            if (!in_array((int)$studentId, $validStudentIds, true)) continue;
            if ($gradeVal === null || $gradeVal === '' || $gradeVal === '-') continue;

            $finalValue = null;
            if ($isKinder) {
                if (is_numeric($gradeVal)) {
                    $finalValue = (float)$gradeVal;
                }
            } else {
                if (is_numeric($gradeVal)) {
                    $num = (float)$gradeVal;
                    if ($num >= 60 && $num <= 100) {
                        $finalValue = $num;
                    }
                }
            }

            if ($finalValue !== null) {
                Grade::updateOrCreate(
                    [
                        'student_id' => (int)$studentId,
                        'subject_id' => $assignment->subject_id,
                        'school_year_id' => $assignment->school_year_id,
                        'quarter' => $quarter,
                    ],
                    [
                        'grade_value' => $finalValue,
                        'encoded_by' => Auth::id(),
                        'encoded_at' => now(),
                    ]
                );
                $syncedCount++;
            }
        }

        \App\Services\AuditLogger::log(
            'UPDATE_GRADE',
            Auth::user()->name . ' saved Term ' . $quarter . ' class record & synced ' . $syncedCount . ' term grades for ' . optional($assignment->subject)->name . ' (' . $gradeLevel . ').',
            [
                'assignment_id' => $assignment->id,
                'quarter' => $quarter,
                'synced_count' => $syncedCount,
            ]
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Class record saved and ' . $syncedCount . ' term grades successfully synchronized to SF9!',
                'synced_count' => $syncedCount,
                'class_record_id' => $classRecord->id,
            ]);
        }

        return redirect()->route('teacher.grades.encode', ['assignment' => $assignment, 'quarter' => $quarter])
            ->with('success', 'Class record saved and ' . $syncedCount . ' term grades successfully synchronized to SF9!');
    }

    public function store(Request $request, SubjectAssignment $assignment)
    {
        if ($assignment->teacher_id !== Auth::id()) {
            abort(403);
        }

        $gradeLevel = $assignment->grade_level ?: optional($assignment->subject)->grade_level;
        $isKinder = in_array(strtolower(trim((string) $gradeLevel)), ['kinder', 'kindergarten'], true);

        $gradesInput = (array) $request->input('grades', []);
        $firstStudentGrades = !empty($gradesInput) ? (array) reset($gradesInput) : [];

        // Detect matrix submission (all 3 terms submitted together)
        $isMatrix = $request->boolean('matrix') || (
            !empty($firstStudentGrades) && (
                isset($firstStudentGrades[1]) || isset($firstStudentGrades[2]) || isset($firstStudentGrades[3])
            )
        );

        if ($isMatrix) {
            if ($isKinder) {
                $request->validate([
                    'grades' => 'required|array',
                    'grades.*.*.value' => 'nullable|string|in:B,D,C,b,d,c,1,2,3,1.00,2.00,3.00,BG,DV,CO,bg,dv,co',
                ]);
            } else {
                $request->validate([
                    'grades' => 'required|array',
                    'grades.*.*.value' => 'nullable|numeric|min:60|max:100',
                ]);
            }
        } else {
            if ($isKinder) {
                $request->validate([
                    'quarter' => 'required|integer|min:1|max:3',
                    'grades' => 'required|array',
                    'grades.*.value' => 'nullable|string|in:B,D,C,b,d,c,1,2,3,1.00,2.00,3.00,BG,DV,CO,bg,dv,co',
                ]);
            } else {
                $request->validate([
                    'quarter' => 'required|integer|min:1|max:3',
                    'grades' => 'required|array',
                    'grades.*.value' => 'nullable|numeric|min:60|max:100',
                ]);
            }
        }

        $term = (int) ($request->quarter ?? $request->term ?? 1);

        $validStudentIds = Student::enrolledInTerm($assignment->school_year_id, $gradeLevel, ['enrolled', 'pending'])
            ->pluck('students.id')
            ->all();

        $submittedStudentIds = array_map('intval', array_keys($gradesInput));
        $invalidStudentIds = array_diff($submittedStudentIds, $validStudentIds);
        if (!empty($invalidStudentIds)) {
            return back()->withErrors([
                'grades' => 'One or more students are not part of this class section.'
            ])->withInput();
        }

        $parseDbVal = function ($val) use ($isKinder) {
            if ($val === null || $val === '') {
                return null;
            }
            if ($isKinder) {
                $upperVal = strtoupper(trim((string)$val));
                if ($upperVal === 'CO' || $upperVal === 'C' || $val == '3' || $val == '3.00') {
                    return 3.00;
                } elseif ($upperVal === 'DV' || $upperVal === 'D' || $val == '2' || $val == '2.00') {
                    return 2.00;
                } elseif ($upperVal === 'BG' || $upperVal === 'B' || $val == '1' || $val == '1.00') {
                    return 1.00;
                }
                return null;
            } else {
                if (!is_numeric($val)) return null;
                $num = (float)$val;
                return ($num >= 60 && $num <= 100) ? $num : null;
            }
        };

        $updatedStudentIds = [];

        if ($isMatrix) {
            foreach ($gradesInput as $studentId => $termData) {
                if (!in_array((int)$studentId, $validStudentIds, true)) continue;
                for ($t = 1; $t <= 3; $t++) {
                    if (array_key_exists($t, (array)$termData)) {
                        $raw = is_array($termData[$t]) ? ($termData[$t]['value'] ?? null) : $termData[$t];
                        if ($raw === '' || $raw === null) {
                            // If explicit empty submitted, remove any existing grade so cell can be cleared
                            Grade::where([
                                'student_id' => $studentId,
                                'subject_id' => $assignment->subject_id,
                                'school_year_id' => $assignment->school_year_id,
                                'quarter' => $t,
                            ])->delete();
                            continue;
                        }
                        $dbVal = $parseDbVal($raw);
                        if ($dbVal !== null) {
                            Grade::updateOrCreate(
                                [
                                    'student_id' => $studentId,
                                    'subject_id' => $assignment->subject_id,
                                    'school_year_id' => $assignment->school_year_id,
                                    'quarter' => $t,
                                ],
                                [
                                    'grade_value' => $dbVal,
                                    'encoded_by' => Auth::id(),
                                    'encoded_at' => now(),
                                ]
                            );
                            $updatedStudentIds[$studentId] = true;
                        }
                    }
                }
            }
        } else {
            foreach ($gradesInput as $studentId => $data) {
                if (!in_array((int)$studentId, $validStudentIds, true)) continue;
                if (isset($data['value']) && $data['value'] !== null && $data['value'] !== '') {
                    $dbVal = $parseDbVal($data['value']);
                    if ($dbVal !== null) {
                        Grade::updateOrCreate(
                            [
                                'student_id' => $studentId,
                                'subject_id' => $assignment->subject_id,
                                'school_year_id' => $assignment->school_year_id,
                                'quarter' => $term,
                            ],
                            [
                                'grade_value' => $dbVal,
                                'encoded_by' => Auth::id(),
                                'encoded_at' => now(),
                            ]
                        );
                        $updatedStudentIds[$studentId] = true;
                    }
                }
            }
        }

        \App\Services\AuditLogger::log(
            'UPDATE_GRADE',
            Auth::user()->name . ' updated ' . ($gradeLevel ?: 'class') . ' grades for ' . optional($assignment->subject)->name . ($isMatrix ? ' (All 3 Terms).' : ' (Term ' . $term . ').'),
            [
                'grade_level' => $gradeLevel,
                'subject' => optional($assignment->subject)->name,
                'term' => $isMatrix ? 'all_3_terms' : (int)$term,
            ]
        );

        // Dispatch notifications to students and parents
        $subjectName = optional($assignment->subject)->name ?: 'Subject';
        $quarterLabel = $isMatrix ? 'All Terms' : "Term {$term}";
        $teacherName = Auth::user()->name ?: 'Faculty Teacher';

        if (!empty($updatedStudentIds)) {
            $studentsToNotify = Student::with(['user', 'parents.user'])
                ->whereIn('id', array_keys($updatedStudentIds))
                ->get();

            foreach ($studentsToNotify as $stu) {
                // 1. Notify Student
                if ($stu->user) {
                    \App\Services\NotificationService::send(
                        $stu->user,
                        "Grade Posted: {$subjectName}",
                        "Evaluation scores have been posted for {$subjectName} ({$quarterLabel}). Check your academic records.",
                        category: 'academic',
                        priority: 'normal',
                        actionUrl: route('student.grades.index', [], false),
                        senderName: $teacherName,
                        senderRole: 'teacher',
                        icon: 'award'
                    );
                }

                // 2. Notify Linked Parent(s)
                foreach ($stu->parents as $parent) {
                    if ($parent->user) {
                        \App\Services\NotificationService::send(
                            $parent->user,
                            "Grade Update: {$stu->full_name} - {$subjectName}",
                            "Evaluation scores have been posted for {$stu->full_name} in {$subjectName} ({$quarterLabel}).",
                            category: 'academic',
                            priority: 'normal',
                            actionUrl: route('parent.grades.index', ['student_id' => $stu->id], false),
                            senderName: $teacherName,
                            senderRole: 'teacher',
                            icon: 'award'
                        );
                    }
                }
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $isMatrix
                    ? 'All 3 term grades saved and synchronized to SF9 report cards!'
                    : "Term {$term} grades saved successfully.",
                'updated_count' => count($updatedStudentIds),
                'is_matrix' => $isMatrix,
                'timestamp' => now()->format('h:i A'),
            ]);
        }

        return redirect()->route('teacher.grades.encode', $assignment)
            ->with('success', $isMatrix ? 'All 3 term grades saved successfully.' : "Term {$term} grades saved successfully.");
    }

    public function import(Request $request, SubjectAssignment $assignment)
    {
        if ($assignment->teacher_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt,xlsx,xls|max:2048',
        ]);

        $assignment->load('subject');

        $gradeLevel = $assignment->grade_level ?: optional($assignment->subject)->grade_level;
        $studentsQuery = Student::enrolledInTerm($assignment->school_year_id, $gradeLevel, ['enrolled', 'pending']);
        if ($assignment->section_id) {
            $studentsQuery->whereHas('enrollments', fn($eq) => $eq->where('section_id', $assignment->section_id)->where('school_year_id', $assignment->school_year_id));
        }

        $students = $studentsQuery->get()->keyBy('student_number');

        try {
            $importer = new GradesImport($assignment, $students);
            $uploadedFile = $request->file('csv_file');
            $ext = strtolower($uploadedFile->getClientOriginalExtension());
            $readerType = match ($ext) {
                'csv', 'txt' => \Maatwebsite\Excel\Excel::CSV,
                'xls' => \Maatwebsite\Excel\Excel::XLS,
                'xlsx' => \Maatwebsite\Excel\Excel::XLSX,
                default => null,
            };
            Excel::import($importer, $uploadedFile, null, $readerType);
            
            $updated = $importer->updatedCount;
            $skipped = $importer->skippedCount;

            $message = "{$updated} grade entries imported successfully.";
            if ($skipped > 0) {
                $message .= " {$skipped} rows or invalid scores were skipped.";
            }

            \App\Services\AuditLogger::log(
                'UPDATE_GRADE',
                Auth::user()->name . ' imported ' . ($assignment->grade_level ?: 'class') . ' grades for ' . optional($assignment->subject)->name . ' via CSV/Excel.',
                [
                    'grade_level' => $assignment->grade_level ?: optional($assignment->subject)->grade_level,
                    'subject' => optional($assignment->subject)->name,
                    'imported_rows' => $updated,
                ]
            );

            if ($request->boolean('from_encode') || str_contains(url()->previous(), '/encode')) {
                return redirect()
                    ->route('teacher.grades.encode', $assignment)
                    ->with('success', $message);
            }

            return redirect()
                ->route('teacher.grades.index', ['grade_level' => $assignment->grade_level ?: optional($assignment->subject)->grade_level])
                ->with('success', $message);

        } catch (\Exception $e) {
            return back()->withErrors(['csv_file' => 'Error importing file: ' . $e->getMessage()]);
        }
    }

    public function exportTemplate(SubjectAssignment $assignment)
    {
        if ($assignment->teacher_id !== Auth::id()) {
            abort(403);
        }

        $assignment->load(['subject']);
        $gradeLevel = $assignment->grade_level ?: optional($assignment->subject)->grade_level;
        $fileName = 'grading_template_' . strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', optional($assignment->subject)->code . '_' . $gradeLevel), '_')) . '.xlsx';

        return Excel::download(new GradeTemplateExport($assignment), $fileName);
    }
}
