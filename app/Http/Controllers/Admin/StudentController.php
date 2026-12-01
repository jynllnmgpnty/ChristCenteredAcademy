<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\SchoolYear;
use App\Models\User;
use App\Mail\AccountCredentialsMail;
use App\Services\PasswordGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\StudentsImport;
use App\Services\StudentRegistrationImportParser;
use App\Services\AuditLogger;

class StudentController extends Controller
{
    /**
     * Display a listing of the students.
     */
    public function index(Request $request)
    {
        if (!app()->runningUnitTests() && !Cache::get('cca_sis_archive_harmonized_20261110_v2')) {
            try {
                \Illuminate\Support\Facades\Artisan::call('cca:sync-archive-statuses');
                Cache::forever('cca_sis_archive_harmonized_20261110_v2', true);
            } catch (\Throwable $e) {
                Log::warning('SIS archive self-healing sync skipped: ' . $e->getMessage());
            }
        }

        $activeSchoolYear = SchoolYear::where('is_current', true)->first();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        $baseQuery = Student::query();
        if ($request->input('status_filter') !== 'archived') {
            $baseQuery->where('enrollment_status', '!=', 'archived');
        }

        // Academic Year Scoping:
        // Automatically filters to the active academic year unless the admin explicitly chooses another year (including past/archived years) or 'all'.
        // Past SIS data can be freely browsed and searched without activating that academic year.
        $selectedSchoolYear = $request->input('school_year_id');
        $isSearching = $request->filled('search');

        if ($selectedSchoolYear === 'all') {
            // View across all academic years
        } elseif (!empty($selectedSchoolYear)) {
            $baseQuery->where(function ($q) use ($selectedSchoolYear) {
                $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $selectedSchoolYear))
                  ->orWhere(fn($sq) => $sq->where('school_year_id', $selectedSchoolYear)
                      ->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $selectedSchoolYear)));
            });
        } elseif ($isSearching && !$request->has('school_year_id')) {
            // If searching by keyword without explicitly locking to a specific term, search across all academic years
            $selectedSchoolYear = 'all';
        } elseif ($activeSchoolYear) {
            $baseQuery->where(function ($q) use ($activeSchoolYear) {
                $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $activeSchoolYear->id))
                  ->orWhere(fn($sq) => $sq->where('school_year_id', $activeSchoolYear->id)
                      ->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $activeSchoolYear->id)));
            });
            $selectedSchoolYear = (string) $activeSchoolYear->id;
        }

        if ($request->filled('grade_level') && $request->grade_level !== 'all') {
            $gradeFilter = $request->grade_level;
            $gradeAliases = \App\Http\Controllers\Admin\GradeLevelController::getGradeAliases($gradeFilter);
            if ($selectedSchoolYear && $selectedSchoolYear !== 'all') {
                $baseQuery->where(function ($q) use ($gradeAliases, $selectedSchoolYear) {
                    $q->whereHas('enrollments', function ($eq) use ($gradeAliases, $selectedSchoolYear) {
                        $eq->where('school_year_id', $selectedSchoolYear)
                           ->whereIn('grade_level', $gradeAliases);
                    })->orWhere(function ($sq) use ($gradeAliases, $selectedSchoolYear) {
                        $sq->where('school_year_id', $selectedSchoolYear)
                           ->whereIn('grade_level', $gradeAliases)
                           ->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $selectedSchoolYear));
                    });
                });
            } else {
                $baseQuery->where(function ($q) use ($gradeAliases) {
                    $q->whereIn('grade_level', $gradeAliases)
                      ->orWhereHas('enrollments', fn($eq) => $eq->whereIn('grade_level', $gradeAliases));
                });
            }
        }

        $selectedSchoolYearModel = (!empty($selectedSchoolYear) && $selectedSchoolYear !== 'all')
            ? $schoolYears->firstWhere('id', (int) $selectedSchoolYear)
            : null;
        $isPastSelected = $selectedSchoolYearModel ? $selectedSchoolYearModel->isPast() : false;

        $noParentCondition = function ($q) {
            $q->doesntHave('parents')->where(function ($sq) {
                $sq->whereNull('guardian_name')
                   ->orWhere('guardian_name', '')
                   ->orWhere('guardian_name', 'Parent / Guardian');
            });
        };

        // Critical Rule: ONLY current year registered accounts require activation.
        // When filtering all academic years or past academic years, historical records do not need activation.
        $pendingCondition = function ($q) use ($selectedSchoolYear, $isPastSelected, $activeSchoolYear) {
            if ($isPastSelected) {
                $q->whereRaw('1 = 0');
            } elseif ($selectedSchoolYear === 'all') {
                $q->whereNull('credentials_sent_at');
                if ($activeSchoolYear) {
                    $q->where(function ($sq) use ($activeSchoolYear) {
                        $sq->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $activeSchoolYear->id))
                          ->orWhere('school_year_id', $activeSchoolYear->id);
                    });
                }
            } else {
                $q->whereNull('credentials_sent_at');
            }
        };

        $counts = [
            'all'         => (clone $baseQuery)->count(),
            'pending'     => (clone $baseQuery)->where($pendingCondition)->count(),
            'activated'   => (clone $baseQuery)->whereNotNull('credentials_sent_at')->count(),
            'noparent'    => (clone $baseQuery)->where($noParentCondition)->count(),
        ];

        $query = (clone $baseQuery)->with(['schoolYear', 'user', 'parents.user', 'enrollments.schoolYear']);

        $statusFilter = $request->input('status_filter', 'all');
        if ($statusFilter === 'pending') {
            $query->where($pendingCondition);
        } elseif ($statusFilter === 'activated') {
            $query->whereNotNull('credentials_sent_at');
        } elseif ($statusFilter === 'noparent') {
            $query->where($noParentCondition);
        } elseif ($statusFilter === 'installment') {
            if ($selectedSchoolYear && $selectedSchoolYear !== 'all') {
                $query->whereHas('enrollments', function ($eq) use ($selectedSchoolYear) {
                    $eq->where('school_year_id', (int) $selectedSchoolYear)
                        ->where('payment_scheme', '!=', 'full_payment');
                });
            } else {
                $query->where('payment_scheme', '!=', 'full_payment');
            }
        } elseif ($statusFilter === 'archived') {
            if ($selectedSchoolYear && $selectedSchoolYear !== 'all') {
                $syId = (int) $selectedSchoolYear;
                $query->where(function ($q) use ($syId) {
                    $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $syId)->where('enrollment_status', 'archived'))
                      ->orWhere('enrollment_status', 'archived');
                });
            } else {
                $query->where('enrollment_status', 'archived');
            }
        } elseif (in_array($statusFilter, ['enrolled', 'dropped', 'transferred', 'graduated'], true)) {
            if ($selectedSchoolYear && $selectedSchoolYear !== 'all') {
                $syId = (int) $selectedSchoolYear;
                $query->where(function ($q) use ($statusFilter, $syId) {
                    $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $syId)->where('enrollment_status', $statusFilter))
                      ->orWhere(fn($sq) => $sq->where('school_year_id', $syId)->where('enrollment_status', $statusFilter)->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $syId)));
                });
            } else {
                $query->where('enrollment_status', $statusFilter);
            }
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $searchLower = '%' . strtolower($search) . '%';
            $query->where(function ($q) use ($searchLower) {
                $q->whereRaw('LOWER(student_number) LIKE ?', [$searchLower])
                  ->orWhereRaw('LOWER(first_name) LIKE ?', [$searchLower])
                  ->orWhereRaw('LOWER(middle_name) LIKE ?', [$searchLower])
                  ->orWhereRaw('LOWER(last_name) LIKE ?', [$searchLower])
                  ->orWhereRaw('LOWER(lrn) LIKE ?', [$searchLower])
                  ->orWhereRaw("LOWER(COALESCE(first_name, '') || ' ' || COALESCE(last_name, '')) LIKE ?", [$searchLower])
                  ->orWhereRaw("LOWER(COALESCE(last_name, '') || ', ' || COALESCE(first_name, '')) LIKE ?", [$searchLower])
                  ->orWhereRaw("LOWER(COALESCE(first_name, '') || ' ' || COALESCE(middle_name, '') || ' ' || COALESCE(last_name, '')) LIKE ?", [$searchLower])
                  ->orWhereHas('user', function ($uq) use ($searchLower) {
                      $uq->whereRaw('LOWER(name) LIKE ?', [$searchLower])
                         ->orWhereRaw('LOWER(first_name) LIKE ?', [$searchLower])
                         ->orWhereRaw('LOWER(last_name) LIKE ?', [$searchLower]);
                  });
            });
        }

        $pastMatchesCount = 0;
        if ($isSearching && $selectedSchoolYear && $selectedSchoolYear !== 'all') {
            $searchLower = '%' . strtolower($search) . '%';
            $pastMatchesCount = Student::where(function ($q) use ($searchLower) {
                $q->whereRaw('LOWER(student_number) LIKE ?', [$searchLower])
                  ->orWhereRaw('LOWER(first_name) LIKE ?', [$searchLower])
                  ->orWhereRaw('LOWER(middle_name) LIKE ?', [$searchLower])
                  ->orWhereRaw('LOWER(last_name) LIKE ?', [$searchLower])
                  ->orWhereRaw('LOWER(lrn) LIKE ?', [$searchLower])
                  ->orWhereRaw("LOWER(COALESCE(first_name, '') || ' ' || COALESCE(last_name, '')) LIKE ?", [$searchLower])
                  ->orWhereRaw("LOWER(COALESCE(last_name, '') || ', ' || COALESCE(first_name, '')) LIKE ?", [$searchLower])
                  ->orWhereRaw("LOWER(COALESCE(first_name, '') || ' ' || COALESCE(middle_name, '') || ' ' || COALESCE(last_name, '')) LIKE ?", [$searchLower])
                  ->orWhereHas('user', function ($uq) use ($searchLower) {
                      $uq->whereRaw('LOWER(name) LIKE ?', [$searchLower])
                         ->orWhereRaw('LOWER(first_name) LIKE ?', [$searchLower])
                         ->orWhereRaw('LOWER(last_name) LIKE ?', [$searchLower]);
                  });
            })
            ->where(function ($q) use ($selectedSchoolYear) {
                $q->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $selectedSchoolYear))
                  ->where('school_year_id', '!=', $selectedSchoolYear);
            })
            ->count();
        }

        if ($request->filled('payment_scheme')) {
            if ($selectedSchoolYear && $selectedSchoolYear !== 'all') {
                $scheme = $request->payment_scheme;
                $query->whereHas('enrollments', function ($eq) use ($selectedSchoolYear, $scheme) {
                    $eq->where('school_year_id', (int) $selectedSchoolYear)
                        ->where('payment_scheme', $scheme);
                });
            } else {
                $query->where('payment_scheme', $request->payment_scheme);
            }
        }

        $students = $query->latest()->paginate(10)->withQueryString();
        $gradeLevels = \App\Http\Controllers\Admin\GradeLevelController::GRADE_LEVELS;

        return view('admin.students.index', compact(
            'students', 'counts', 'gradeLevels', 'statusFilter',
            'schoolYears', 'activeSchoolYear', 'selectedSchoolYear',
            'pastMatchesCount'
        ));
    }

    /**
     * Show the form for importing students.
     */
    public function showImportForm()
    {
        return view('admin.students.import');
    }

    /**
     * Download comprehensive sample CSV roster import template containing all registration fields.
     */
    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="cca_student_import_template.csv"',
        ];

        // Complete list of all headers corresponding to the 5 registration tabs
        $columns = [
            // Tab 1: Basic Info
            'student_number',
            'first_name',
            'middle_name',
            'last_name',
            'grade_level',
            'academic_year',
            'gender',
            'date_of_birth',
            'age_upon_enrollment',
            'address',
            'siblings_count',
            'lrn',
            'payment_scheme',
            'date_enrolled',
            'remarks',

            // Tab 2: Family Directory
            'parental_status',
            // Father Profile
            'father_name',
            'father_mobile',
            'father_email',
            'father_birthday',
            'father_religion',
            'father_nationality',
            'father_education',
            'father_occupation',
            'father_employer',
            'father_address',
            'father_fb',
            // Mother Profile
            'mother_name',
            'mother_mobile',
            'mother_email',
            'mother_birthday',
            'mother_religion',
            'mother_nationality',
            'mother_education',
            'mother_occupation',
            'mother_employer',
            'mother_address',
            'mother_fb',
            // Guardian Profile
            'guardian_name',
            'guardian_relationship',
            'guardian_phone',
            'guardian_email',
            'guardian_occupation',
            'guardian_address',
            'guardian_fb',

            // Tab 3: Residency & Referral
            'residency_status',
            'home_ownership',
            'previous_school',
            'disciplinary_history',
            'marketing_referral',

            // Tab 4: Dev Flags
            'dev_flags_physical',
            'dev_flags_social',
            'dev_flags_emotional',
            'dev_flags_cognitive',
            'dev_flags_speech',

            // Tab 5: Document Checklist
            'interview',
            'psa',
            'photos',
            'sf9_kinder',
            'eccd',
            'kinder_certificate',
            'sf10_es',
            'sf9_transferee',
            'sf10_transferee',
        ];

        $buildRow = function (array $data) use ($columns) {
            $row = [];
            foreach ($columns as $col) {
                $row[] = $data[$col] ?? '';
            }
            return $row;
        };

        $currentSyName = \App\Models\SchoolYear::where('is_current', true)->value('name') ?? '2026-2027';

        // Sample 1: Learner living with parents (Grade 3 transferee)
        $sample1Data = [
            'student_number'        => '23-004',
            'first_name'            => 'Dylan Clavis',
            'middle_name'           => 'B.',
            'last_name'             => 'Baldivino',
            'grade_level'           => 'Grade 3',
            'academic_year'         => $currentSyName,
            'gender'                => 'Male',
            'date_of_birth'         => '2018-08-07',
            'age_upon_enrollment'   => '8',
            'address'               => 'Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City',
            'siblings_count'        => '1',
            'lrn'                   => '427030230011',
            'payment_scheme'        => 'installment',
            'date_enrolled'         => '2026-06-15',
            'remarks'               => '',
            'parental_status'       => 'Married in Church',
            'father_name'           => 'Cliford Bagor Baldivino',
            'father_mobile'         => '09102758371',
            'father_email'          => 'clifordbaldivino@gmail.com',
            'father_birthday'       => '1985-05-12',
            'father_religion'       => 'Roman Catholic',
            'father_nationality'    => 'Filipino',
            'father_education'      => 'College Graduate',
            'father_occupation'     => 'Engineer',
            'father_employer'       => 'Private Firm',
            'father_address'        => 'Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City',
            'father_fb'             => 'Cliford Baldivino',
            'mother_name'           => 'Mae Baldivino',
            'mother_mobile'         => '09106547091',
            'mother_email'          => 'mae.baldivino@gmail.com',
            'mother_birthday'       => '1987-10-24',
            'mother_religion'       => 'Roman Catholic',
            'mother_nationality'    => 'Filipino',
            'mother_education'      => 'College Graduate',
            'mother_occupation'     => 'Accountant',
            'mother_employer'       => 'Lipa City Hall',
            'mother_address'        => 'Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City',
            'mother_fb'             => 'Mae Baldivino',
            'guardian_name'         => '',
            'guardian_relationship' => '',
            'guardian_phone'        => '',
            'guardian_email'        => '',
            'guardian_occupation'   => '',
            'guardian_address'      => '',
            'guardian_fb'           => '',
            'residency_status'      => 'With parents',
            'home_ownership'        => 'Owned',
            'previous_school'       => 'Lipa Montessori',
            'disciplinary_history'  => '',
            'marketing_referral'    => 'Internet / Social Media',
            'dev_flags_physical'    => 'Asthma triggers in cold weather',
            'dev_flags_social'      => '',
            'dev_flags_emotional'   => '',
            'dev_flags_cognitive'   => '',
            'dev_flags_speech'      => '',
            'interview'             => 'yes',
            'psa'                   => 'yes',
            'photos'                => 'yes',
            'sf9_kinder'            => '',
            'eccd'                  => '',
            'kinder_certificate'    => '',
            'sf10_es'               => 'to_follow',
            'sf9_transferee'        => 'yes',
            'sf10_transferee'       => 'to_follow',
        ];

        // Sample 2: Learner living with guardian (Father & Mother columns left blank)
        $sample2Data = [
            'student_number'        => '24-004',
            'first_name'            => 'James Calvin',
            'middle_name'           => '',
            'last_name'             => 'Napeas',
            'grade_level'           => 'Grade 3',
            'academic_year'         => $currentSyName,
            'gender'                => 'Male',
            'date_of_birth'         => '2018-04-18',
            'age_upon_enrollment'   => '8',
            'address'               => 'Purok 3, Inosluban, Lipa City',
            'siblings_count'        => '0',
            'lrn'                   => '',
            'payment_scheme'        => 'installment',
            'date_enrolled'         => '2026-06-18',
            'remarks'               => '',
            'parental_status'       => 'Separated',
            'father_name'           => '',
            'father_mobile'         => '',
            'father_email'          => '',
            'father_birthday'       => '',
            'father_religion'       => '',
            'father_nationality'    => '',
            'father_education'      => '',
            'father_occupation'     => '',
            'father_employer'       => '',
            'father_address'        => '',
            'father_fb'             => '',
            'mother_name'           => '',
            'mother_mobile'         => '',
            'mother_email'          => '',
            'mother_birthday'       => '',
            'mother_religion'       => '',
            'mother_nationality'    => '',
            'mother_education'      => '',
            'mother_occupation'     => '',
            'mother_employer'       => '',
            'mother_address'        => '',
            'mother_fb'             => '',
            'guardian_name'         => 'Jessica C. Napeas',
            'guardian_relationship' => 'Aunt',
            'guardian_phone'        => '09124979398',
            'guardian_email'        => 'jessica.napeas@gmail.com',
            'guardian_occupation'   => 'Business Owner',
            'guardian_address'      => 'Purok 3, Inosluban, Lipa City',
            'guardian_fb'           => 'Jessica Napeas',
            'residency_status'      => 'With guardians / others',
            'home_ownership'        => 'Rented',
            'previous_school'       => 'Inosluban Elementary School',
            'disciplinary_history'  => '',
            'marketing_referral'    => 'Friends / Neighbors',
            'dev_flags_physical'    => '',
            'dev_flags_social'      => '',
            'dev_flags_emotional'   => '',
            'dev_flags_cognitive'   => '',
            'dev_flags_speech'      => '',
            'interview'             => 'yes',
            'psa'                   => 'yes',
            'photos'                => 'yes',
            'sf9_kinder'            => '',
            'eccd'                  => '',
            'kinder_certificate'    => '',
            'sf10_es'               => 'to_follow',
            'sf9_transferee'        => 'yes',
            'sf10_transferee'       => 'to_follow',
        ];

        // Sample 3: Minimalist new student with all optional columns left completely blank
        $sample3Data = [
            'student_number'        => '26-0001',
            'first_name'            => 'Maria Clara',
            'middle_name'           => '',
            'last_name'             => 'Santos',
            'grade_level'           => 'Kindergarten',
            'gender'                => 'Female',
            'date_of_birth'         => '2021-01-15',
            'age_upon_enrollment'   => '5',
            'address'               => 'Lipa City, Batangas',
            'siblings_count'        => '0',
            'lrn'                   => '',
            'payment_scheme'        => 'installment',
            'date_enrolled'         => date('Y-m-d'),
        ];

        $sampleRow1 = $buildRow($sample1Data);
        $sampleRow2 = $buildRow($sample2Data);
        $sampleRow3 = $buildRow($sample3Data);

        $callback = function () use ($columns, $sampleRow1, $sampleRow2, $sampleRow3) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, $sampleRow1);
            fputcsv($file, $sampleRow2);
            fputcsv($file, $sampleRow3);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Import a file of students.
     */
    public function import(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt,xls,xlsx|max:10240', // Max 10MB
        ]);

        try {
            $import = new StudentsImport();
            Excel::import($import, $request->file('import_file'));
            
            $failures = $import->failures();
            $filename = $request->file('import_file')->getClientOriginalName();
            
            if ($failures->isNotEmpty()) {
                AuditLogger::log('STUDENTS_IMPORT', "Imported students from {$filename} with {$failures->count()} row error(s).", [
                    'filename' => $filename,
                    'failures_count' => $failures->count()
                ]);

                return redirect()->route('admin.students.import')
                    ->with('success', 'Import completed with some errors.')
                    ->with('import_failures', $failures);
            }

            AuditLogger::log('STUDENTS_IMPORT', "Successfully imported students from {$filename}.", [
                'filename' => $filename,
                'status' => 'success'
            ]);

            return redirect()->route('admin.students.index')->with('success', 'Students imported successfully.');
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
             return redirect()->route('admin.students.import')
                ->with('error', 'Validation error occurred.')
                ->with('import_failures', $e->failures());
        } catch (\Exception $e) {
            Log::error('Student import failed', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.students.import')
                ->with('error', 'Error importing file. Please try again or contact support.');
        }
    }

    /**
     * Parse an uploaded Excel (.xlsx, .xls) or CSV (.csv) file to auto-populate registration fields.
     */
    public function parseSpreadsheet(Request $request, StudentRegistrationImportParser $parser)
    {
        $request->validate([
            'spreadsheet' => 'required|file|max:10240', // Max 10MB
        ]);

        try {
            $file = $request->file('spreadsheet');
            $extension = strtolower($file->getClientOriginalExtension());
            if (!in_array($extension, ['csv', 'txt', 'xls', 'xlsx'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid file format. Please upload an Excel (.xlsx, .xls) or CSV (.csv) file.',
                    'records' => [],
                    'total_records' => 0,
                ], 422);
            }

            $result = $parser->parseUploadedFile($file);

            if (!$result['success']) {
                return response()->json($result, 422);
            }

            return response()->json($result);
        } catch (\Throwable $e) {
            Log::error('Spreadsheet parsing failed for student registration', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to parse spreadsheet: ' . $e->getMessage(),
                'records' => [],
                'total_records' => 0,
            ], 422);
        }
    }

    /**
     * Get the next sequential student number for the given academic year.
     */
    public function getNextStudentNumber(Request $request)
    {
        $year = $request->query('year', date('Y'));
        
        $existingStudents = Student::where('student_number', 'like', "{$year}-%")
            ->orWhere('student_number', 'like', "STU-{$year}-%")
            ->pluck('student_number');

        $existingUsers = User::withTrashed()
            ->whereNotNull('student_id_number')
            ->where(function ($q) use ($year) {
                $q->where('student_id_number', 'like', "{$year}-%")
                  ->orWhere('student_id_number', 'like', "STU-{$year}-%");
            })
            ->pluck('student_id_number');

        $allNumbers = $existingStudents->concat($existingUsers);

        $maxSeq = 0;
        foreach ($allNumbers as $num) {
            if (preg_match('/(\d{4})-(\d+)$/', $num, $matches)) {
                $seq = (int) $matches[2];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        do {
            $maxSeq++;
            $nextNumber = sprintf("%s-%04d", $year, $maxSeq);
            $derivedEmail = strtolower(str_replace('-', '', $nextNumber)) . '@ccalipacity.edu.ph';
            $emailTaken = User::withTrashed()->where('email', $derivedEmail)->exists();
            $idTakenInStudents = Student::where('student_number', $nextNumber)->exists();
            $idTakenInUsers = User::withTrashed()->where('student_id_number', $nextNumber)->exists();
        } while ($emailTaken || $idTakenInStudents || $idTakenInUsers);

        return response()->json([
            'success' => true,
            'next_student_number' => $nextNumber,
        ]);
    }

    /**
     * Live AJAX endpoint to check for potential duplicate student registrations.
     */
    public function checkDuplicate(Request $request)
    {
        $studentNumber = trim($request->input('student_number', ''));
        $lrn = trim($request->input('lrn', ''));
        $firstName = trim($request->input('first_name', ''));
        $middleName = trim($request->input('middle_name', ''));
        $lastName = trim($request->input('last_name', ''));
        $dob = $request->input('date_of_birth');
        $excludeStudentId = $request->input('exclude_id');
        $targetSyId = $request->input('school_year_id') ?: SchoolYear::where('is_current', true)->value('id');

        $conflicts = [];
        $existingProfile = null;
        $existingProfileInfo = null;

        // 1. Student Number is a permanent-person identifier. A match is a
        // re-enrollment if the names agree; otherwise it is a different person
        // trying to reuse someone else's number.
        if ($studentNumber !== '') {
            $profileQuery = Student::where('student_number', $studentNumber);
            if ($excludeStudentId) {
                $profileQuery->where('id', '!=', $excludeStudentId);
            }
            $existingProfile = $profileQuery->first();

            if ($existingProfile) {
                // With a target year we can distinguish a returning learner
                // from a same-year duplicate even when names are omitted. With
                // no target year, an existing number is reported as a conflict
                // because the caller has not told us which enrollment is meant.
                $samePerson = ($firstName === '' || $lastName === '')
                    ? $targetSyId !== null
                    : $this->isSameStudentProfile($existingProfile, $firstName, $lastName);

                if (!$samePerson) {
                    $conflicts['student_number'] = "Student Number '{$studentNumber}' already belongs to {$existingProfile->first_name} {$existingProfile->last_name}. A different learner must use a new Student Number.";
                } elseif ($targetSyId && (
                    $existingProfile->enrollments()->where('school_year_id', $targetSyId)->exists()
                    || (int) $existingProfile->school_year_id === (int) $targetSyId
                )) {
                    $conflicts['student_number'] = "Student #{$studentNumber} is already enrolled in the selected academic year ({$existingProfile->first_name} {$existingProfile->last_name}). Edit that enrollment instead of creating a new one.";
                } else {
                    $existingProfileInfo = [
                        'id' => $existingProfile->id,
                        'student_number' => $existingProfile->student_number,
                        'name' => trim($existingProfile->first_name . ' ' . $existingProfile->last_name),
                        'grade_level' => $existingProfile->grade_level,
                        'school_year_id' => $existingProfile->school_year_id,
                        'message' => "Student #{$studentNumber} already exists as a permanent profile. This registration will add an enrollment for the selected year.",
                    ];
                }
            } else {
                $userQuery = User::where('student_id_number', $studentNumber);
                if ($excludeStudentId) {
                    $studentToExclude = Student::find($excludeStudentId);
                    if ($studentToExclude && $studentToExclude->user_id) {
                        $userQuery->where('id', '!=', $studentToExclude->user_id);
                    }
                }
                $existingUser = $userQuery->first();
                if ($existingUser && $existingUser->role !== 'student') {
                    $conflicts['student_number'] = "ID '{$studentNumber}' is assigned to a non-student account ({$existingUser->name}).";
                }
            }
        }

        // 2. LRN is also globally unique. It may belong to the same profile
        // (re-enrollment), but never to a different learner.
        if ($lrn !== '' && !in_array(strtolower($lrn), ['n/a', 'na', 'none', '0'])) {
            $lrnQuery = Student::where('lrn', $lrn);
            if ($excludeStudentId) {
                $lrnQuery->where('id', '!=', $excludeStudentId);
            }
            $existingLrn = $lrnQuery->first();

            if ($existingLrn && (!$existingProfile || $existingLrn->id !== $existingProfile->id)) {
                $conflicts['lrn'] = "LRN '{$lrn}' already belongs to {$existingLrn->first_name} {$existingLrn->last_name} (Student #{$existingLrn->student_number}).";
            }
        }

        // 3. Demographic duplication (first name + last name + date of birth)
        // is checked globally, excluding the profile being re-enrolled/edited.
        if ($firstName !== '' && $lastName !== '' && !empty($dob)) {
            $parsedDob = \Carbon\Carbon::parse($dob)->format('Y-m-d');
            $demoQuery = Student::whereRaw('LOWER(first_name) = ?', [strtolower($firstName)])
                ->whereRaw('LOWER(last_name) = ?', [strtolower($lastName)])
                ->whereDate('date_of_birth', $parsedDob);

            $excludeId = $excludeStudentId ?: $existingProfile?->id;
            if ($excludeId) {
                $demoQuery->where('id', '!=', $excludeId);
            }

            // If middle name is provided, only flag if matching or if existing has no middle name recorded
            if (!empty($middleName)) {
                $trimmedMiddle = strtolower($middleName);
                $demoQuery->where(function ($q) use ($trimmedMiddle) {
                    $q->whereNull('middle_name')
                      ->orWhere('middle_name', '')
                      ->orWhereRaw('LOWER(middle_name) = ?', [$trimmedMiddle]);
                });
            }

            $existingDemo = $demoQuery->first();

            if ($existingDemo) {
                $dobFormatted = $existingDemo->date_of_birth ? $existingDemo->date_of_birth->format('M d, Y') : $dob;
                $conflicts['demographic'] = "A student named '{$existingDemo->first_name} {$existingDemo->last_name}' born on {$dobFormatted} is already registered under Student #{$existingDemo->student_number}.";
            }
        }

        return response()->json([
            'has_duplicate' => !empty($conflicts),
            'conflicts'     => $conflicts,
            'existing_profile' => $existingProfileInfo,
        ]);
    }

    /**
     * Determine whether an existing permanent profile describes the same
     * learner as the submitted identity fields.
     */
    private function isSameStudentProfile(Student $student, string $firstName, string $lastName): bool
    {
        return strtolower(trim((string) $student->first_name)) === strtolower(trim($firstName))
            && strtolower(trim((string) $student->last_name)) === strtolower(trim($lastName));
    }

    /**
     * Show the form for creating a new student.
     */
    public function create()
    {
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        
        return view('admin.students.create', compact('schoolYears'));
    }

    /**
     * Store a newly created student in storage.
     */
    public function store(Request $request)
    {
        // 1. Idempotency Token Guard: Prevent concurrent rapid double-clicks
        $submissionToken = $request->input('_submission_token');
        $lockKey = $submissionToken ? "student_reg_token_{$submissionToken}" : null;
        if ($lockKey) {
            if (!Cache::add($lockKey, true, now()->addSeconds(30))) {
                return redirect()->route('admin.registration.index')
                    ->with('info', 'Your student registration request was already submitted and is currently processing.');
            }
        }

        // Sanitize LRN if empty or placeholder
        if ($request->has('lrn')) {
            $rawLrn = trim($request->input('lrn') ?? '');
            if ($rawLrn === '' || in_array(strtolower($rawLrn), ['n/a', 'na', 'none', '0'])) {
                $request->merge(['lrn' => null]);
            }
        }

        $targetSyId = $request->input('school_year_id') ?: SchoolYear::where('is_current', true)->value('id');

        if (!$targetSyId) {
            if ($lockKey) {
                Cache::forget($lockKey);
            }

            return redirect()->back()
                ->withInput()
                ->withErrors(['school_year_id' => 'An active academic year is required before a student can be registered.']);
        }

        $request->merge(['student_number' => trim((string) $request->input('student_number'))]);
        $existingStudent = Student::where('student_number', $request->input('student_number'))->first();

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'student_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('students', 'student_number')->ignore($existingStudent?->id),
            ],
            'lrn' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('students', 'lrn')->ignore($existingStudent?->id),
            ],
            'grade_level' => 'required|string',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string',
            'address' => 'nullable|string',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_phone' => 'nullable|string|max:255',
            'guardian_email' => 'nullable|email|max:255',
            'guardian_relationship' => 'nullable|string|max:255',
            'enrollment_status' => 'nullable|in:enrolled,pending,dropped,transferred,graduated,archived',
            'payment_scheme' => 'required|in:full_payment,installment',
            'discount_code' => 'nullable|string|max:255',
            'school_year_id' => 'nullable|exists:school_years,id',
            'date_enrolled' => 'nullable|date',
            'previous_school' => 'nullable|string|max:255',
            'remarks' => 'nullable|string',
            'profile_pic' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            
            // Extended fields
            'guardian_name' => 'nullable|string|max:255',
            'guardian_email' => 'nullable|email|max:255',
            'guardian_phone' => 'nullable|string|max:50',
            'guardian_relationship' => 'nullable|string|max:255',
            'age_upon_enrollment' => 'nullable|integer|min:0',
            'siblings_count' => 'nullable|integer|min:0',
            'parental_status' => 'nullable|string|max:255',
            'residency_status' => 'nullable|string|max:255',
            'home_ownership' => 'nullable|string|max:255',
            'father_profile' => 'nullable|array',
            'mother_profile' => 'nullable|array',
            'guardian_profile' => 'nullable|array',
            'dev_flags_physical' => 'nullable|string',
            'dev_flags_social' => 'nullable|string',
            'dev_flags_emotional' => 'nullable|string',
            'dev_flags_cognitive' => 'nullable|string',
            'dev_flags_speech' => 'nullable|string',
            'disciplinary_history' => 'nullable|string',
            'marketing_referral' => 'nullable|string|max:255',
            'document_checklist' => 'nullable|array',
            'allow_duplicate_demographics' => 'nullable|boolean',
        ]);

        if (!empty($validated['discount_code'] ?? null)) {
            $codes = array_filter(array_map('trim', explode(',', $validated['discount_code'])));
            $validated['discount_code'] = !empty($codes) ? implode(', ', array_map('strtoupper', $codes)) : null;
        } else {
            $validated['discount_code'] = null;
        }
        $validated['school_year_id'] = (int) $targetSyId;
        $validated['enrollment_status'] = Student::determineInitialEnrollmentStatus(
            $existingStudent,
            (int) $targetSyId,
            $validated['enrollment_status'] ?? null
        );

        // 2. Demographic Duplication Guard (First Name + Last Name + Date of Birth)
        if (!empty($validated['date_of_birth']) && !$request->boolean('allow_duplicate_demographics')) {
            $parsedDob = \Carbon\Carbon::parse($validated['date_of_birth'])->format('Y-m-d');
            $demoQuery = Student::whereRaw('LOWER(first_name) = ?', [strtolower(trim($validated['first_name']))])
                ->whereRaw('LOWER(last_name) = ?', [strtolower(trim($validated['last_name']))])
                ->whereDate('date_of_birth', $parsedDob);

            if ($existingStudent) {
                $demoQuery->where('id', '!=', $existingStudent->id);
            }

            // If middle name is provided in both records and they are different, it's not a duplicate
            if (!empty($validated['middle_name'])) {
                $trimmedMiddle = strtolower(trim($validated['middle_name']));
                $demoQuery->where(function ($q) use ($trimmedMiddle) {
                    $q->whereNull('middle_name')
                      ->orWhere('middle_name', '')
                      ->orWhereRaw('LOWER(middle_name) = ?', [$trimmedMiddle]);
                });
            }

            $existingDuplicate = $demoQuery->first();

            if ($existingDuplicate) {
                if ($lockKey) {
                    Cache::forget($lockKey);
                }
                $dobFormatted = $existingDuplicate->date_of_birth ? $existingDuplicate->date_of_birth->format('M d, Y') : $validated['date_of_birth'];
                return redirect()->back()
                    ->withInput()
                    ->withErrors([
                        'first_name' => "Duplicate Record Detected: A student named '{$existingDuplicate->first_name} {$existingDuplicate->last_name}' with birthdate {$dobFormatted} is already enrolled under Student #{$existingDuplicate->student_number}. If this is a distinct learner (e.g. twins or common name), please check the confirmation box to proceed."
                    ]);
            }
        }

        // 2b. Academic Year Enrollment Guard: Prevent duplicate enrollment in the same academic year
        $alreadyEnrolled = \App\Models\Enrollment::where('school_year_id', $targetSyId)
            ->whereHas('student', fn($sq) => $sq->where('student_number', $validated['student_number']))
            ->exists();

        if ($alreadyEnrolled) {
            if ($lockKey) {
                Cache::forget($lockKey);
            }
            return redirect()->back()
                ->withInput()
                ->withErrors([
                    'student_number' => "Student #{$validated['student_number']} is already enrolled in the selected academic year."
                ]);
        }

        // 3. Validate Student ID in User accounts
        $existingUser = User::where('student_id_number', $validated['student_number'])->first();
        if ($existingUser) {
            // Check if this user account belongs to a different person or non-student role
            $userFirstName = strtolower(trim($existingUser->first_name ?: ''));
            $userLastName = strtolower(trim($existingUser->last_name ?: ''));
            $reqFirstName = strtolower(trim($validated['first_name']));
            $reqLastName = strtolower(trim($validated['last_name']));

            $nameMatches = ($userFirstName === $reqFirstName && $userLastName === $reqLastName)
                || (empty($userFirstName) && empty($userLastName) && strtolower(trim($existingUser->name)) === "{$reqFirstName} {$reqLastName}");
            $isLinkedToExistingProfile = $existingStudent
                && (int) $existingStudent->user_id === (int) $existingUser->id;

            if ($existingUser->role !== 'student' || (!$nameMatches && !$isLinkedToExistingProfile)) {
                if ($lockKey) {
                    Cache::forget($lockKey);
                }
                return redirect()->back()
                    ->withInput()
                    ->withErrors([
                        'student_number' => "A user account with Student ID {$validated['student_number']} already exists under '{$existingUser->name}'. Please choose a different Student Number."
                    ]);
            }
        }

        // Clean up any orphaned soft-deleted user with the same student number
        User::onlyTrashed()
            ->where('student_id_number', $validated['student_number'])
            ->forceDelete();

        // The number is globally unique. If it already belongs to a different
        // person, do not let the unique-rule ignore() turn this into an update.
        if ($existingStudent && !$this->isSameStudentProfile($existingStudent, $validated['first_name'], $validated['last_name'])) {
            if ($lockKey) {
                Cache::forget($lockKey);
            }

            return redirect()->back()
                ->withInput()
                ->withErrors([
                    'student_number' => "Student Number {$validated['student_number']} already belongs to {$existingStudent->first_name} {$existingStudent->last_name}. Use a new Student Number for a different learner."
                ]);
        }

        $validated = $this->syncGuardianAndProfiles($validated);

        $storedPhoto = null;
        if ($request->hasFile('profile_pic')) {
            $storedPhoto = $request->file('profile_pic')->store('students/profiles', 'public');
            $validated['profile_pic'] = $storedPhoto;
        }

        // Generate cryptographically secure temporary password
        $plainPassword = PasswordGeneratorService::generate();

        $user = null;
        $student = null;

        // 4. Atomic database transaction
        try {
            DB::transaction(function () use (&$user, &$student, $validated, $plainPassword, $storedPhoto, $existingUser, $existingStudent, $targetSyId) {
                if ($existingUser) {
                    $user = $existingUser;
                } else {
                    $user = User::create([
                        'name' => $validated['first_name'] . ' ' . $validated['last_name'],
                        'first_name' => $validated['first_name'],
                        'last_name' => $validated['last_name'],
                        'email' => null,
                        'role' => 'student',
                        'student_id_number' => $validated['student_number'],
                        'password' => Hash::make($plainPassword),
                        'must_change_password' => true,
                        'is_active' => true,
                        'avatar' => $storedPhoto,
                    ]);
                }

                $validated['user_id'] = $user->id;
                unset($validated['allow_duplicate_demographics']);

                if ($existingStudent) {
                    $student = $existingStudent;
                    $student->update($validated);
                } else {
                    $student = Student::create($validated);
                }

                \App\Models\Enrollment::updateOrCreate(
                    [
                        'student_id'     => $student->id,
                        'school_year_id' => $validated['school_year_id'] ?? $targetSyId,
                    ],
                    [
                        'grade_level'         => $validated['grade_level'],
                        'enrollment_status'   => $validated['enrollment_status'] ?? 'enrolled',
                        'payment_scheme'      => $validated['payment_scheme'] ?? 'installment',
                        'date_enrolled'       => $validated['date_enrolled'] ?? null,
                        'age_upon_enrollment' => $validated['age_upon_enrollment'] ?? null,
                        'previous_school'     => $validated['previous_school'] ?? null,
                        'remarks'             => $validated['remarks'] ?? null,
                        'document_checklist'  => $validated['document_checklist'] ?? null,
                        'discount_code'       => $validated['discount_code'] ?? null,
                    ]
                );

                // Keep the denormalized profile pointer aligned with the
                // active/latest enrollment after every write.
                $student->syncCurrentPointer();

                // Link or create ParentRecord if guardian email and name are present
                if (!empty($validated['guardian_email']) && !empty($validated['guardian_name'])) {
                    $guardianNameParts = explode(' ', trim($validated['guardian_name']), 2);
                    $parentFirstName = $guardianNameParts[0] ?? 'Parent';
                    $parentLastName = $guardianNameParts[1] ?? 'Guardian';
                    $parentEmail = strtolower(trim($validated['guardian_email']));

                    $parentRecord = \App\Models\ParentRecord::firstOrCreate(
                        ['email' => $parentEmail],
                        [
                            'first_name' => $parentFirstName,
                            'last_name'  => $parentLastName,
                            'phone'      => $validated['guardian_phone'] ?? null,
                        ]
                    );

                    $student->parents()->syncWithoutDetaching([
                        $parentRecord->id => ['relationship' => $validated['guardian_relationship'] ?? 'Guardian']
                    ]);
                }

                if (($validated['enrollment_status'] ?? 'enrolled') === 'enrolled') {
                    try {
                        app(\App\Services\Finance\FeeAssessmentManager::class)
                            ->reassessStudentFinancials($student, (int) $validated['school_year_id'], $validated['discount_code'] ?? null);
                    } catch (\Throwable $fe) {
                        Log::warning("Fee assessment on student creation failed: " . $fe->getMessage());
                    }
                }
            });
        } catch (\Throwable $e) {
            if ($lockKey) {
                Cache::forget($lockKey);
            }
            if ($storedPhoto) {
                Storage::disk('public')->delete($storedPhoto);
            }
            Log::error('Student registration transaction failed: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()->withInput()->with('error', 'Failed to register student due to a database error. Please try again.');
        }

        // 5. SIS Record Successfully Saved
        // Account activation and dual credentials dispatch are managed from the Registration Hub
        $msg = $student->isActivated()
            ? "Student {$student->full_name} ({$student->student_number}) has been officially re-enrolled. Their existing portal login credentials remain active."
            : "SIS record for {$student->full_name} ({$student->student_number}) created as Pending. Activate and send their portal account in the Registration Hub to automatically switch them to Enrolled.";

        return redirect()->route('admin.registration.index', ['search' => $student->student_number])
            ->with('success', $msg);
    }

    /**
     * Display the specified student.
     */
    public function show(Student $student)
    {
        $student->load([
            'schoolYear',
            'user',
            'parents.user',
            'parents.students',
            'academicHistories.schoolYear',
            'studentFees.feeStructure',
            'studentFees.payments',
            'payments.studentFee.feeStructure',
            'grades.subject',
            'attendances',
            'studentDiscounts.discount',
        ]);
        $allParents = \App\Models\ParentRecord::with('user')->orderBy('last_name')->orderBy('first_name')->get();
        $activeDiscounts = \App\Models\Discount::where('is_active', true)->orderBy('name')->get();
        return view('admin.students.show', compact('student', 'allParents', 'activeDiscounts'));
    }

    /**
     * Show the form for editing the specified student.
     */
    public function edit(Student $student)
    {
        $student->loadMissing(['user', 'schoolYear']);
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        
        return view('admin.students.edit', compact('student', 'schoolYears'));
    }

    /**
     * Update the specified student in storage.
     */
    public function update(Request $request, Student $student)
    {
        $targetSyId = $request->input('school_year_id')
            ?: $student->school_year_id
            ?: \App\Models\SchoolYear::where('is_current', true)->value('id');

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'student_number' => [
                'required',
                'string',
                Rule::unique('students', 'student_number')->ignore($student->id),
                Rule::unique('users', 'student_id_number')->ignore($student->user_id),
            ],
            'lrn' => [
                'nullable',
                'string',
                Rule::unique('students', 'lrn')->ignore($student->id),
            ],
            'grade_level' => 'required|string',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string',
            'address' => 'nullable|string',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_phone' => 'nullable|string|max:255',
            'guardian_email' => 'nullable|email|max:255',
            'guardian_relationship' => 'nullable|string|max:255',
            'enrollment_status' => 'nullable|in:enrolled,pending,dropped,transferred,graduated,archived',
            'payment_scheme' => 'required|in:full_payment,installment',
            'discount_code' => 'nullable|string|max:255',
            'school_year_id' => 'nullable|exists:school_years,id',
            'date_enrolled' => 'nullable|date',
            'previous_school' => 'nullable|string|max:255',
            'remarks' => 'nullable|string',
            'profile_pic' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',

            // Extended fields
            'age_upon_enrollment' => 'nullable|integer|min:0',
            'siblings_count' => 'nullable|integer|min:0',
            'parental_status' => 'nullable|string|max:255',
            'residency_status' => 'nullable|string|max:255',
            'home_ownership' => 'nullable|string|max:255',
            'father_profile' => 'nullable|array',
            'mother_profile' => 'nullable|array',
            'guardian_profile' => 'nullable|array',
            'dev_flags_physical' => 'nullable|string',
            'dev_flags_social' => 'nullable|string',
            'dev_flags_emotional' => 'nullable|string',
            'dev_flags_cognitive' => 'nullable|string',
            'dev_flags_speech' => 'nullable|string',
            'disciplinary_history' => 'nullable|string',
            'marketing_referral' => 'nullable|string|max:255',
            'document_checklist' => 'nullable|array',
        ]);

        // Demographic Duplication Guard on Update
        if (!empty($validated['date_of_birth'])) {
            $parsedDob = \Carbon\Carbon::parse($validated['date_of_birth'])->format('Y-m-d');
            $demoQuery = Student::whereRaw('LOWER(first_name) = ?', [strtolower(trim($validated['first_name']))])
                ->whereRaw('LOWER(last_name) = ?', [strtolower(trim($validated['last_name']))])
                ->whereDate('date_of_birth', $parsedDob)
                ->where('id', '!=', $student->id);

            $existingDuplicate = $demoQuery->first();

            if ($existingDuplicate) {
                $dobFormatted = $existingDuplicate->date_of_birth ? $existingDuplicate->date_of_birth->format('M d, Y') : $validated['date_of_birth'];
                return redirect()->back()
                    ->withInput()
                    ->withErrors([
                        'first_name' => "Duplicate Record Detected: Another student named '{$existingDuplicate->first_name} {$existingDuplicate->last_name}' with birthdate {$dobFormatted} is already enrolled under Student #{$existingDuplicate->student_number} for this academic year."
                    ]);
            }
        }

        if ($request->hasFile('profile_pic')) {
            if ($student->profile_pic) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($student->profile_pic);
            }
            $validated['profile_pic'] = $request->file('profile_pic')->store('students/profiles', 'public');
        }

        $validated = $this->syncGuardianAndProfiles($validated);
        $existingYearStatus = $targetSyId
            ? $student->enrollments()->where('school_year_id', (int) $targetSyId)->value('enrollment_status')
            : null;
        $validated['enrollment_status'] = $validated['enrollment_status']
            ?? $existingYearStatus
            ?? ($student->isActivated() ? 'enrolled' : ($student->enrollment_status ?? 'pending'));
        if ($targetSyId) {
            if (!empty($validated['discount_code'] ?? null)) {
            $codes = array_filter(array_map('trim', explode(',', $validated['discount_code'])));
            $validated['discount_code'] = !empty($codes) ? implode(', ', array_map('strtoupper', $codes)) : null;
        } else {
            $validated['discount_code'] = null;
        }
        $validated['school_year_id'] = (int) $targetSyId;
        }

        $student->update($validated);

        if ($targetSyId) {
            \App\Models\Enrollment::updateOrCreate(
                [
                    'student_id'     => $student->id,
                    'school_year_id' => (int) $targetSyId,
                ],
                [
                    'grade_level'         => $validated['grade_level'],
                    'enrollment_status'   => $validated['enrollment_status'] ?? 'enrolled',
                    'payment_scheme'      => $validated['payment_scheme'] ?? 'installment',
                    'date_enrolled'       => $validated['date_enrolled'] ?? null,
                    'age_upon_enrollment' => $validated['age_upon_enrollment'] ?? null,
                    'previous_school'     => $validated['previous_school'] ?? null,
                    'remarks'             => $validated['remarks'] ?? null,
                    'document_checklist'  => $validated['document_checklist'] ?? null,
                    'discount_code'       => $validated['discount_code'] ?? null,
                ]
            );

            // Restore the pointer to the active/latest enrollment after a
            // historical-year edit. The profile itself is not year-scoped.
            $student->syncCurrentPointer();
            $student->refresh();

            try {
                app(\App\Services\Finance\FeeAssessmentManager::class)
                    ->reassessStudentFinancials($student, (int) $targetSyId, $validated['discount_code'] ?? null);
            } catch (\Throwable $fe) {
                Log::warning("Fee reassessment on student update failed: " . $fe->getMessage());
            }
        }

        // Also update linked User record details if it exists
        if ($student->user) {
            $userUpdates = [
                'name' => $validated['first_name'] . ' ' . $validated['last_name'],
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'student_id_number' => $validated['student_number'],
            ];
            if (isset($validated['profile_pic'])) {
                $userUpdates['avatar'] = $validated['profile_pic'];
            }
            $student->user->update($userUpdates);
        }

        // Also synchronize updated contact details with linked ParentRecord
        if ($student->parents && $student->parents->isNotEmpty()) {
            $guardianPhone = $student->guardian_phone;
            if (!empty($guardianPhone) && !str_starts_with(trim($guardianPhone), '#')) {
                foreach ($student->parents as $p) {
                    if (empty($p->phone) || str_starts_with(trim((string)$p->phone), '#')) {
                        $p->phone = $guardianPhone;
                        $p->save();
                    }
                }
            }
        }

        return redirect()->route('admin.students.show', $student)->with('success', 'Student record updated successfully.');
    }

    /**
     * Remove the specified student from storage.
     */
    public function destroy(Request $request, Student $student)
    {
        // 1. Role verification: Requester must be an Admin with students permission
        $user = $request->user();
        if (!$user || !$user->isAdmin() || !$user->hasAdminPermission('students')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Unauthorized. You do not have permission to delete student records.',
                ], 403);
            }
            abort(403, 'Unauthorized. You do not have permission to delete student records.');
        }

        $studentName = $student->full_name;
        $studentNumber = $student->student_number;
        $studentId = $student->id;
        $linkedUserId = $student->user_id;

        // Archive student record (soft archive without purging records)
        if ($request->input('action') === 'archive') {
            $student->update(['enrollment_status' => 'archived']);

            if (class_exists(\App\Services\AuditLogger::class)) {
                \App\Services\AuditLogger::log(
                    'ARCHIVE_STUDENT',
                    "Admin {$user->name} ({$user->email}) archived student {$studentName} (Student No: {$studentNumber}).",
                    ['student_id' => $studentId]
                );
            }
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'    => true,
                    'message'    => "Student '{$studentName}' has been archived. Records are kept.",
                    'student_id' => $studentId,
                ]);
            }
            return redirect()->route('admin.students.index')->with('success', "Student '{$studentName}' has been archived. Records are kept.");
        }

        // Unarchive / restore student
        if ($request->input('action') === 'unarchive') {
            $restoredStatus = $student->enrollments()
                ->whereHas('schoolYear', fn ($q) => $q->where('is_current', true))
                ->value('enrollment_status');

            if (!$restoredStatus) {
                $restoredStatus = $student->enrollments()
                    ->join('school_years', 'school_years.id', '=', 'enrollments.school_year_id')
                    ->orderByDesc('school_years.start_date')
                    ->value('enrollments.enrollment_status');
            }

            if (!in_array($restoredStatus, ['enrolled', 'pending', 'dropped', 'transferred', 'graduated'], true)) {
                $restoredStatus = 'enrolled';
            }

            $student->update(['enrollment_status' => $restoredStatus]);
            $student->syncCurrentPointer();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'    => true,
                    'message'    => "Student '{$studentName}' has been restored to active list.",
                    'student_id' => $studentId,
                ]);
            }
            return redirect()->route('admin.students.index')->with('success', "Student '{$studentName}' has been restored.");
        }

        // Hard delete safety guard: require confirmation parameter
        if ($request->input('confirm_delete') !== 'DELETE' && !$request->has('force')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Type DELETE to confirm permanent removal of student and all associated records.',
                ], 422);
            }
            return redirect()->back()->with('error', 'Type DELETE to confirm permanent removal.');
        }

        try {
            DB::transaction(function () use ($student) {
                // Delete stored profile picture if exists
                if ($student->profile_pic && !str_starts_with($student->profile_pic, 'http')) {
                    Storage::disk('public')->delete($student->profile_pic);
                }

                // If a linked user account exists, permanently remove it so its email and student_id_number do not cause duplicate collision
                if ($student->user) {
                    $student->user->forceDelete();
                }

                // Delete the student record (cascading foreign keys handle dependents)
                $student->delete();
            });

            // 2. Audit trail logging
            if (class_exists(\App\Services\AuditLogger::class)) {
                \App\Services\AuditLogger::log(
                    'DELETE_STUDENT',
                    "Admin {$user->name} ({$user->email}) deleted SIS student record for {$studentName} (Student No: {$studentNumber}, ID: {$studentId}).",
                    [
                        'student_id'      => $studentId,
                        'student_number'  => $studentNumber,
                        'student_name'    => $studentName,
                        'linked_user_id'  => $linkedUserId,
                        'deleted_by'      => $user->email,
                        'deleted_at'      => now()->toDateTimeString(),
                    ]
                );
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'    => true,
                    'message'    => "Student '{$studentName}' ({$studentNumber}) was successfully deleted.",
                    'student_id' => $studentId,
                ]);
            }

            return redirect()->route('admin.students.index')->with(
                'success',
                "Student record for {$studentName} ({$studentNumber}) has been deleted successfully."
            );
        } catch (\Throwable $e) {
            Log::error("Failed to delete student ID {$studentId}: " . $e->getMessage(), ['exception' => $e]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Failed to delete student record due to a server error. Please try again.',
                ], 500);
            }

            return redirect()->back()->with('error', 'Failed to delete student record. Please try again.');
        }
    }

    /**
     * Update the student's enrollment status (enrolled, dropped, transferred).
     */
    public function updateStatus(Request $request, Student $student)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:enrolled,dropped,transferred,pending,graduated,archived',
            'school_year_id' => 'nullable|exists:school_years,id',
        ]);

        $newStatus = strtolower(trim($validated['status']));
        $oldStatus = $student->enrollment_status ?? 'pending';

        // Contextual school year: from request, from student, or active year
        $targetSyId = $request->input('school_year_id')
            ?: ($student->school_year_id ?: SchoolYear::where('is_current', true)->value('id'));

        try {
            DB::transaction(function () use ($student, $newStatus, $targetSyId) {
                if ($targetSyId) {
                    $enrollment = \App\Models\Enrollment::where('student_id', $student->id)
                        ->where('school_year_id', (int) $targetSyId)
                        ->first();

                    if ($enrollment) {
                        $enrollment->update(['enrollment_status' => $newStatus]);
                    } else {
                        \App\Models\Enrollment::create([
                            'student_id'        => $student->id,
                            'school_year_id'    => (int) $targetSyId,
                            'grade_level'       => $student->grade_level ?? 'Grade 1',
                            'enrollment_status' => $newStatus,
                            'payment_scheme'    => $student->payment_scheme ?? 'installment',
                        ]);
                    }
                }

                $student->enrollment_status = $newStatus;
                $student->save();
                $student->syncCurrentPointer();
            });

            if (class_exists(\App\Services\AuditLogger::class)) {
                \App\Services\AuditLogger::log(
                    'STUDENT_STATUS_UPDATE',
                    "Updated enrollment status for student #{$student->student_number} ({$student->full_name}) from '{$oldStatus}' to '{$newStatus}'.",
                    [
                        'student_id'     => $student->id,
                        'student_number' => $student->student_number,
                        'old_status'     => $oldStatus,
                        'new_status'     => $newStatus,
                        'school_year_id' => $targetSyId,
                    ]
                );
            }

            $label = match ($newStatus) {
                'enrolled'    => 'Enrolled',
                'dropped'     => 'Dropped',
                'transferred' => 'Transferred',
                default       => ucfirst($newStatus),
            };

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'    => true,
                    'message'    => "Status for {$student->full_name} updated to {$label}.",
                    'status'     => $newStatus,
                    'status_lbl' => $label,
                    'student_id' => $student->id,
                ]);
            }

            return redirect()->back()->with('success', "Status for {$student->full_name} updated to {$label}.");
        } catch (\Throwable $e) {
            Log::error("Failed to update status for student ID {$student->id}: " . $e->getMessage(), ['exception' => $e]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Failed to update student status due to a server error.',
                ], 500);
            }

            return redirect()->back()->with('error', 'Failed to update student status.');
        }
    }

    /**
     * Display the official printable ID card for the student.
     */
    public function idCard(Student $student)
    {
        $student->load(['schoolYear', 'user']);
        $schoolYearName = $student->schoolYear?->name ?? '2026 - 2027';
        $name = "{$student->first_name} " . ($student->middle_name ? $student->middle_name[0] . '. ' : '') . $student->last_name;
        
        $guardianName = $student->guardian_name ?: ($student->father_profile['name'] ?? $student->mother_profile['name'] ?? 'Parent / Guardian');
        $guardianPhone = $student->guardian_phone ?: ($student->father_profile['mobile'] ?? $student->mother_profile['mobile'] ?? $student->guardian_email ?? 'Tel: (043) 404-9927');

        return view('id-card.show', [
            'cardType'             => 'student',
            'idNumber'             => $student->student_number,
            'name'                 => $name,
            'levelOrRole'          => $student->grade_level ?: 'Student',
            'schoolYear'           => 'SY: ' . $schoolYearName,
            'photoUrl'             => $student->avatar_url,
            'emergencyContactName' => $guardianName,
            'emergencyContactPhone'=> $guardianPhone,
            'backUrl'              => route('admin.students.show', $student),
            'uploadUrl'            => route('admin.students.upload-id-photo', $student),
            'canUpload'            => true,
        ]);
    }

    /**
     * Display the official printable 2-page Student Information Sheet.
     */
    public function informationSheet(Student $student)
    {
        $student->load(['schoolYear', 'user', 'parents.user', 'parents.students']);
        return view('admin.students.information-sheet', compact('student'));
    }

    /**
     * Handle quick AJAX photo upload from ID Card screen.
     */
    public function uploadIdPhoto(Request $request, Student $student)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        if ($student->profile_pic) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($student->profile_pic);
        }

        $path = $request->file('photo')->store('students/profiles', 'public');
        $student->profile_pic = $path;
        $student->save();

        if ($student->user) {
            $student->user->avatar = $path;
            $student->user->save();
        }

        return response()->json([
            'success' => true,
            'url'     => asset('storage/' . $path),
        ]);
    }

    /**
     * Synchronize root guardian contact columns with nested family profiles.
     */
    protected function syncGuardianAndProfiles(array $validated): array
    {
        $guardianRel = $validated['guardian_relationship'] ?? null;
        $fatherProfile = $validated['father_profile'] ?? [];
        $motherProfile = $validated['mother_profile'] ?? [];
        $guardianProfile = $validated['guardian_profile'] ?? [];

        // 1. Resolve guardian email if empty
        if (empty($validated['guardian_email'])) {
            if (!empty($guardianProfile['email'])) {
                $validated['guardian_email'] = $guardianProfile['email'];
            } elseif (!empty($fatherProfile['email']) && ($guardianRel === 'Father' || empty($motherProfile['email']))) {
                $validated['guardian_email'] = $fatherProfile['email'];
            } elseif (!empty($motherProfile['email'])) {
                $validated['guardian_email'] = $motherProfile['email'];
            }
        }

        // 2. Resolve guardian name if empty
        if (empty($validated['guardian_name'])) {
            if (!empty($guardianProfile['name'])) {
                $validated['guardian_name'] = $guardianProfile['name'];
            } elseif (!empty($fatherProfile['name']) && ($guardianRel === 'Father' || empty($motherProfile['name']))) {
                $validated['guardian_name'] = $fatherProfile['name'];
            } elseif (!empty($motherProfile['name'])) {
                $validated['guardian_name'] = $motherProfile['name'];
            }
        }

        // 3. Resolve guardian phone if empty
        if (empty($validated['guardian_phone'])) {
            if (!empty($guardianProfile['mobile'])) {
                $validated['guardian_phone'] = $guardianProfile['mobile'];
            } elseif (!empty($fatherProfile['mobile']) && ($guardianRel === 'Father' || empty($motherProfile['mobile']))) {
                $validated['guardian_phone'] = $fatherProfile['mobile'];
            } elseif (!empty($motherProfile['mobile'])) {
                $validated['guardian_phone'] = $motherProfile['mobile'];
            }
        }

        // 4. Resolve guardian relationship if empty
        if (empty($validated['guardian_relationship'])) {
            if (!empty($guardianProfile['relationship'])) {
                $validated['guardian_relationship'] = $guardianProfile['relationship'];
            } elseif (!empty($fatherProfile['name']) && empty($motherProfile['name'])) {
                $validated['guardian_relationship'] = 'Father';
            } elseif (!empty($motherProfile['name']) && empty($fatherProfile['name'])) {
                $validated['guardian_relationship'] = 'Mother';
            } elseif (!empty($motherProfile['name']) && !empty($fatherProfile['name'])) {
                $validated['guardian_relationship'] = ($validated['guardian_name'] ?? '') === ($fatherProfile['name'] ?? '') ? 'Father' : 'Mother';
            }
        }

        // 5. Backfill profiles if root contact exists but profile email is missing
        if (!empty($validated['guardian_email'])) {
            if (!empty($fatherProfile['name']) && empty($fatherProfile['email']) && in_array($validated['guardian_relationship'] ?? '', ['Father', 'Parents'], true)) {
                $fatherProfile['email'] = $validated['guardian_email'];
                $validated['father_profile'] = $fatherProfile;
            }
            if (!empty($motherProfile['name']) && empty($motherProfile['email']) && in_array($validated['guardian_relationship'] ?? '', ['Mother', 'Parents'], true)) {
                $motherProfile['email'] = $validated['guardian_email'];
                $validated['mother_profile'] = $motherProfile;
            }
            if (!empty($guardianProfile['name']) && empty($guardianProfile['email'])) {
                $guardianProfile['email'] = $validated['guardian_email'];
                $validated['guardian_profile'] = $guardianProfile;
            }
        }

        return $validated;
    }
}
