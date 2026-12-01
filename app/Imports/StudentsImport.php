<?php

namespace App\Imports;

use App\Models\SchoolYear;
use App\Models\Student;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class StudentsImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnFailure, WithEvents
{
    use SkipsFailures;

    private ?int $currentSchoolYearId;
    private ?string $activeSheetGrade = null;
    private array $resolvedSchoolYears = [];

    public function __construct()
    {
        $this->currentSchoolYearId = SchoolYear::where('is_current', true)->value('id');
        \App\Rules\UniqueInSchoolYear::resetSeen();
    }

    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event) {
                $sheetTitle = $event->sheet->getDelegate()->getTitle();
                $this->activeSheetGrade = $this->detectGradeLevel($sheetTitle);
            },
        ];
    }

    /**
     * Pre-process and normalize row data prior to validation.
     */
    public function prepareForValidation(array $row, int $index): array
    {
        // 1. Student Number / ID
        $studentNumber = $row['student_number'] 
            ?? $row['student_num']
            ?? $row['student_no'] 
            ?? $row['stu_'] 
            ?? $row['stu'] 
            ?? $row['student_id'] 
            ?? $row['id_number']
            ?? $row['id_no']
            ?? null;
        $row['student_number'] = $studentNumber !== null ? trim((string)$studentNumber) : null;

        // 2. Student Names
        $row['first_name'] = $row['first_name'] 
            ?? $row['first_name_mi'] 
            ?? $row['first_name_m_i'] 
            ?? $row['firstname'] 
            ?? null;
        $row['last_name'] = $row['last_name'] ?? $row['lastname'] ?? $row['surname'] ?? null;
        $row['middle_name'] = $row['middle_name'] 
            ?? $row['middle_n']
            ?? $row['middle_name_mi'] 
            ?? $row['middle_initial'] 
            ?? $row['m_i'] 
            ?? $row['mi'] 
            ?? null;

        // Smart parse single full name (e.g. "Baldivino, Dylan Clavis B." or "Dylan Clavis Baldivino")
        if (empty($row['first_name']) && !empty($row['student_name'] ?? $row['name'] ?? $row['pupil_name'] ?? null)) {
            $fullName = trim((string)($row['student_name'] ?? $row['name'] ?? $row['pupil_name']));
            if (str_contains($fullName, ',')) {
                [$last, $rest] = explode(',', $fullName, 2);
                $row['last_name'] = trim($last);
                $restTokens = array_values(array_filter(preg_split('/\s+/', trim($rest))));
                if (count($restTokens) > 1 && preg_match('/^[A-Z]\.?$/i', end($restTokens))) {
                    $row['middle_name'] = array_pop($restTokens);
                    $row['first_name'] = implode(' ', $restTokens);
                } else {
                    $row['first_name'] = implode(' ', $restTokens);
                }
            } else {
                $tokens = array_values(array_filter(preg_split('/\s+/', $fullName)));
                if (count($tokens) >= 2) {
                    $row['last_name'] = array_pop($tokens);
                    if (count($tokens) > 1 && preg_match('/^[A-Z]\.?$/i', end($tokens))) {
                        $row['middle_name'] = array_pop($tokens);
                    }
                    $row['first_name'] = implode(' ', $tokens);
                } else {
                    $row['first_name'] = $fullName;
                    $row['last_name'] = $fullName;
                }
            }
        }

        // Check if first_name has trailing middle initial e.g. "Dylan Clavis B."
        if (!empty($row['first_name']) && empty($row['middle_name'])) {
            $fnTokens = array_values(array_filter(preg_split('/\s+/', trim((string)$row['first_name']))));
            if (count($fnTokens) > 1 && preg_match('/^[A-Z]\.?$/i', end($fnTokens))) {
                $row['middle_name'] = array_pop($fnTokens);
                $row['first_name'] = implode(' ', $fnTokens);
            }
        }

        $row['first_name'] = !empty($row['first_name']) ? trim((string)$row['first_name']) : null;
        $row['last_name'] = !empty($row['last_name']) ? trim((string)$row['last_name']) : null;
        $row['middle_name'] = !empty($row['middle_name']) ? trim((string)$row['middle_name']) : null;

        // 3. Grade Level
        $rawGrade = $row['grade_level'] 
            ?? $row['grade_le']
            ?? $row['grade'] 
            ?? $row['year_level'] 
            ?? $row['class'] 
            ?? $this->activeSheetGrade 
            ?? null;
        $row['grade_level'] = $this->detectGradeLevel($rawGrade);

        // 3b. Academic Year / School Year Detection
        $rawSy = $row['academic_year'] 
            ?? $row['school_year'] 
            ?? $row['school_year_id'] 
            ?? $row['sy'] 
            ?? $row['school_yr'] 
            ?? null;
        $row['school_year_id'] = $this->resolveSchoolYearId($rawSy);

        // 4. Gender Detection
        $rawGender = $row['gender'] ?? $row['sex'] ?? $row['student_gender'] ?? $row['student_sex'] ?? null;
        $row['gender'] = $this->detectGender($rawGender);

        // 5. Date of Birth Detection & Age Calculation
        $rawDob = $row['date_of_birth'] ?? $row['birthday'] ?? $row['dob'] ?? $row['birthdate'] ?? null;
        $row['date_of_birth'] = $this->detectDateOfBirth($rawDob);
        $rawAge = $row['age_upon_enrollment'] ?? $row['age'] ?? null;
        if (!empty($rawAge) && is_numeric($rawAge)) {
            $row['age_upon_enrollment'] = (int)$rawAge;
        } else {
            $row['age_upon_enrollment'] = !empty($row['date_of_birth']) ? Carbon::parse($row['date_of_birth'])->age : null;
        }

        // 6. Address Detection
        $rawAddress = $row['address'] ?? $row['home_address'] ?? $row['residential_address'] ?? $row['complete_address'] ?? null;
        $row['address'] = !empty($rawAddress) ? trim((string)$rawAddress) : null;

        // 7. DepEd LRN (Learner Reference Number)
        $rawLrn = $row['lrn'] ?? $row['lrn_'] ?? $row['lrn_number'] ?? null;
        if ($rawLrn !== null) {
            $cleanLrn = trim(preg_replace('/\s+/', '', (string)$rawLrn));
            $row['lrn'] = in_array(strtoupper($cleanLrn), ['', 'N/A', 'NA', 'NONE', '0', '-'], true) ? null : $cleanLrn;
        } else {
            $row['lrn'] = null;
        }

        // 8. Enrollment Status & Payment Scheme
        $rawStatus = $row['enrollment_status'] ?? $row['status'] ?? null;
        $row['_has_explicit_status'] = $rawStatus !== null && trim((string) $rawStatus) !== '';
        $statusStr = strtolower(trim((string) ($rawStatus ?? 'enrolled')));
        $row['enrollment_status'] = in_array($statusStr, ['enrolled', 'pending', 'dropped', 'transferred', 'graduated'], true) ? $statusStr : 'enrolled';

        $rawScheme = $row['payment_scheme'] ?? $row['scheme'] ?? 'installment';
        $schemeStr = strtolower(trim((string)$rawScheme));
        $row['payment_scheme'] = in_array($schemeStr, ['full_payment', 'installment'], true) ? $schemeStr : 'installment';

        // 9. Parent & Guardian Smart Detection
        $parentDetails = $this->detectParentDetails($row);
        $row['guardian_name'] = $parentDetails['name'];
        $row['guardian_email'] = $parentDetails['email'];
        $row['guardian_phone'] = $parentDetails['phone'];
        $row['guardian_relationship'] = $parentDetails['relationship'];
        $row['father_profile'] = $parentDetails['father_profile'];
        $row['mother_profile'] = $parentDetails['mother_profile'];
        $row['guardian_profile'] = $parentDetails['guardian_profile'];

        // 10. Extended SIS Attributes
        $rawDateEnrolled = $row['date_enrolled'] ?? $row['enrollment_date'] ?? null;
        $row['date_enrolled'] = !empty($rawDateEnrolled) ? $this->detectDateOfBirth($rawDateEnrolled) : null;
        $row['remarks'] = !empty($row['remarks']) ? trim((string)$row['remarks']) : null;

        $row['parental_status'] = !empty($row['parental_status'] ?? $row['marital_status'] ?? null) ? trim((string)($row['parental_status'] ?? $row['marital_status'])) : null;
        $row['residency_status'] = !empty($row['residency_status'] ?? $row['living_status'] ?? null) ? trim((string)($row['residency_status'] ?? $row['living_status'])) : null;
        $row['home_ownership'] = !empty($row['home_ownership'] ?? $row['ownership'] ?? null) ? trim((string)($row['home_ownership'] ?? $row['ownership'])) : null;
        $row['previous_school'] = !empty($row['previous_school'] ?? $row['last_school'] ?? null) ? trim((string)($row['previous_school'] ?? $row['last_school'])) : null;
        $row['disciplinary_history'] = !empty($row['disciplinary_history'] ?? null) ? trim((string)$row['disciplinary_history']) : null;
        $row['marketing_referral'] = !empty($row['marketing_referral'] ?? $row['referral'] ?? null) ? trim((string)($row['marketing_referral'] ?? $row['referral'])) : null;
        $row['siblings_count'] = isset($row['siblings_count']) && trim((string)$row['siblings_count']) !== ''
            ? (int)preg_replace('/[^0-9]/', '', (string)$row['siblings_count'])
            : null;

        $row['dev_flags_physical'] = !empty($row['dev_flags_physical'] ?? $row['allergies'] ?? null) ? trim((string)($row['dev_flags_physical'] ?? $row['allergies'])) : null;
        $row['dev_flags_social'] = !empty($row['dev_flags_social'] ?? null) ? trim((string)$row['dev_flags_social']) : null;
        $row['dev_flags_emotional'] = !empty($row['dev_flags_emotional'] ?? null) ? trim((string)$row['dev_flags_emotional']) : null;
        $row['dev_flags_cognitive'] = !empty($row['dev_flags_cognitive'] ?? null) ? trim((string)$row['dev_flags_cognitive']) : null;
        $row['dev_flags_speech'] = !empty($row['dev_flags_speech'] ?? null) ? trim((string)$row['dev_flags_speech']) : null;

        $checklist = [];
        $checklistFields = ['interview', 'psa', 'photos', 'sf9_kinder', 'eccd', 'kinder_certificate', 'sf10_es', 'sf9_transferee', 'sf10_transferee'];
        foreach ($checklistFields as $chk) {
            if (isset($row[$chk]) && trim((string)$row[$chk]) !== '') {
                $val = strtolower(trim((string)$row[$chk]));
                if (in_array($val, ['yes', 'y', '1', 'true', 'received'], true)) {
                    $checklist[$chk] = 'yes';
                } elseif (str_contains($val, 'follow') || in_array($val, ['tf', 'to_follow'], true)) {
                    $checklist[$chk] = 'to_follow';
                } else {
                    $checklist[$chk] = 'no';
                }
            }
        }
        $row['document_checklist'] = !empty($checklist) ? $checklist : null;

        return $row;
    }

    /**
     * @param array $row
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        $schoolYearId = !empty($row['school_year_id'])
            ? (int) $row['school_year_id']
            : $this->currentSchoolYearId;

        if (!$schoolYearId || empty($row['student_number'])) {
            return null;
        }

        $studentNumber = trim((string) $row['student_number']);
        $student = Student::where('student_number', $studentNumber)->first();

        $identityFields = array_filter([
            'first_name'            => $row['first_name'] ?? null,
            'last_name'             => $row['last_name'] ?? null,
            'middle_name'           => $row['middle_name'] ?? null,
            'lrn'                   => $row['lrn'] ?? null,
            'gender'                => $row['gender'] ?? null,
            'date_of_birth'         => $row['date_of_birth'] ?? null,
            'address'               => $row['address'] ?? null,
            'guardian_name'         => $row['guardian_name'] ?? null,
            'guardian_email'        => $row['guardian_email'] ?? null,
            'guardian_phone'        => $row['guardian_phone'] ?? null,
            'guardian_relationship' => $row['guardian_relationship'] ?? null,
            'father_profile'        => $row['father_profile'] ?? null,
            'mother_profile'        => $row['mother_profile'] ?? null,
            'guardian_profile'      => $row['guardian_profile'] ?? null,
            'parental_status'       => $row['parental_status'] ?? null,
            'residency_status'      => $row['residency_status'] ?? null,
            'home_ownership'        => $row['home_ownership'] ?? null,
            'disciplinary_history'  => $row['disciplinary_history'] ?? null,
            'marketing_referral'    => $row['marketing_referral'] ?? null,
            'siblings_count'        => $row['siblings_count'] ?? null,
            'dev_flags_physical'    => $row['dev_flags_physical'] ?? null,
            'dev_flags_social'      => $row['dev_flags_social'] ?? null,
            'dev_flags_emotional'   => $row['dev_flags_emotional'] ?? null,
            'dev_flags_cognitive'   => $row['dev_flags_cognitive'] ?? null,
            'dev_flags_speech'      => $row['dev_flags_speech'] ?? null,
        ], static fn ($value) => $value !== null && $value !== '');

        $resolvedEnrollmentStatus = Student::determineInitialEnrollmentStatus(
            $student,
            $schoolYearId,
            $row['enrollment_status'] ?? null,
            !empty($row['_has_explicit_status'])
        );

        $enrollmentFields = array_merge([
            'grade_level'       => $row['grade_level'],
            'enrollment_status' => $resolvedEnrollmentStatus,
            'payment_scheme'    => $row['payment_scheme'] ?? 'installment',
        ], array_filter([
            'date_enrolled'       => $row['date_enrolled'] ?? null,
            'age_upon_enrollment' => $row['age_upon_enrollment'] ?? null,
            'previous_school'     => $row['previous_school'] ?? null,
            'remarks'             => $row['remarks'] ?? null,
            'document_checklist'  => $row['document_checklist'] ?? null,
        ], static fn ($value) => $value !== null));

        $existingUserId = \App\Models\User::where('student_id_number', $studentNumber)->value('id');

        if ($student) {
            // Permanent profile: refresh identity/guardian facts, but do not
            // overwrite year-specific fields directly. Those belong to the
            // enrollment row below and the pointer is synced from it.
            if ($existingUserId && !$student->user_id) {
                $identityFields['user_id'] = $existingUserId;
            }

            $student->update($identityFields);
        } else {
            $student = Student::create(array_merge($identityFields, $enrollmentFields, [
                'student_number'      => $studentNumber,
                'school_year_id'      => $schoolYearId,
                'user_id'             => $existingUserId,
                'credentials_sent_at' => null,
            ]));
        }

        \App\Models\Enrollment::updateOrCreate(
            [
                'student_id'     => $student->id,
                'school_year_id' => $schoolYearId,
            ],
            $enrollmentFields
        );

        // Keep the denormalized profile pointer aligned with the active/latest
        // enrollment after every imported row.
        $student->syncCurrentPointer();

        // Auto-link ParentRecord if guardian email and name are present
        $gEmail = strtolower(trim($student->guardian_email ?? ''));
        $gName = trim($student->guardian_name ?? '');
        if (!empty($gEmail) && !empty($gName)) {
            $nameParts = explode(' ', $gName, 2);
            $parentRecord = \App\Models\ParentRecord::firstOrCreate(
                ['email' => $gEmail],
                [
                    'first_name' => $nameParts[0] ?? 'Parent',
                    'last_name'  => $nameParts[1] ?? 'Guardian',
                    'phone'      => $student->guardian_phone ?? null,
                ]
            );

            $student->parents()->syncWithoutDetaching([
                $parentRecord->id => ['relationship' => $student->guardian_relationship ?? 'Guardian']
            ]);
        }

        if ($resolvedEnrollmentStatus === 'enrolled') {
            try {
                app(\App\Services\Billing\FeeAssessmentService::class)
                    ->assessStudent($student, (int) $schoolYearId);
            } catch (\Throwable $fe) {
                \Illuminate\Support\Facades\Log::warning("Fee assessment on student import failed for student {$student->id}: " . $fe->getMessage());
            }
        }

        return null;
    }

    public function rules(): array
    {
        return [
            'student_number'    => ['required', 'string', new \App\Rules\UniqueInSchoolYear('student_number')],
            'lrn'               => ['nullable', 'string', new \App\Rules\UniqueInSchoolYear('lrn')],
            'first_name'        => 'required|string|max:255',
            'last_name'         => 'required|string|max:255',
            'grade_level'       => 'required|string',
            'school_year_id'    => 'required|exists:school_years,id',
            'gender'            => 'nullable|in:Male,Female,Other',
            'date_of_birth'     => 'nullable|date',
            'date_enrolled'     => 'nullable|date',
            'remarks'           => 'nullable|string',
            'enrollment_status' => 'nullable|in:enrolled,pending,dropped,transferred,graduated',
            'payment_scheme'    => 'nullable|in:full_payment,installment',
        ];
    }

    /**
     * Automatically resolve, match, or register the school year based on CSV/XLSX input.
     */
    public function resolveSchoolYearId($raw): ?int
    {
        if (empty($raw)) {
            return $this->currentSchoolYearId;
        }

        if (is_numeric($raw)) {
            $id = (int)$raw;
            if (isset($this->resolvedSchoolYears[$id])) {
                return $this->resolvedSchoolYears[$id];
            }
            $exists = SchoolYear::where('id', $id)->value('id');
            if ($exists) {
                return $this->resolvedSchoolYears[$id] = $exists;
            }
        }

        $clean = trim((string)$raw);
        if ($clean === '') {
            return $this->currentSchoolYearId;
        }

        // Normalize hyphen and whitespace, e.g. "2026 - 2027" -> "2026-2027"
        $normalized = preg_replace('/\s*[-–\/]\s*/', '-', $clean);
        $cacheKey = strtolower($normalized);

        if (isset($this->resolvedSchoolYears[$cacheKey])) {
            return $this->resolvedSchoolYears[$cacheKey];
        }

        // 1. Direct case-insensitive match on name
        $found = SchoolYear::whereRaw('LOWER(name) = ?', [strtolower($clean)])
            ->orWhereRaw('LOWER(name) = ?', [strtolower($normalized)])
            ->first();

        // 2. Check formatted year range pattern e.g. "2026-2027"
        if (!$found && preg_match('/(\d{4})\s*[-–\/]\s*(\d{4})/', $clean, $m)) {
            $formattedName = "{$m[1]}-{$m[2]}";
            $found = SchoolYear::where('name', $formattedName)
                ->orWhere('name', 'like', "%{$m[1]}%{$m[2]}%")
                ->first();

            if (!$found) {
                $found = SchoolYear::firstOrCreate(
                    ['name' => $formattedName],
                    [
                        'start_date' => "{$m[1]}-08-01",
                        'end_date'   => "{$m[2]}-05-31",
                        'is_current' => false,
                    ]
                );
            }
        } elseif (!$found && preg_match('/(\d{4})/', $clean, $m)) {
            $y1 = (int)$m[1];
            $y2 = $y1 + 1;
            $formattedName = "{$y1}-{$y2}";
            $found = SchoolYear::where('name', $formattedName)
                ->orWhere('name', 'like', "%{$m[1]}%")
                ->first();

            if (!$found) {
                $found = SchoolYear::firstOrCreate(
                    ['name' => $formattedName],
                    [
                        'start_date' => "{$y1}-08-01",
                        'end_date'   => "{$y2}-05-31",
                        'is_current' => false,
                    ]
                );
            }
        }

        if ($found) {
            return $this->resolvedSchoolYears[$cacheKey] = $found->id;
        }

        return $this->resolvedSchoolYears[$cacheKey] = $this->currentSchoolYearId;
    }

    /**
     * Standardize grade level string.
     */
    public function detectGradeLevel(?string $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }

        $raw = trim($raw);

        if (preg_match('/kinder/i', $raw)) {
            return 'Kinder';
        }
        if (preg_match('/(?:grade\s*(?:one|1)|g1\b|\b1\b)/i', $raw)) {
            return 'Grade 1';
        }
        if (preg_match('/(?:grade\s*(?:two|2)|g2\b|\b2\b)/i', $raw)) {
            return 'Grade 2';
        }
        if (preg_match('/(?:grade\s*(?:three|3)|g3\b|\b3\b)/i', $raw)) {
            return 'Grade 3';
        }
        if (preg_match('/(?:grade\s*(?:four|4)|g4\b|\b4\b)/i', $raw)) {
            return 'Grade 4';
        }
        if (preg_match('/(?:grade\s*(?:five|5)|g5\b|\b5\b)/i', $raw)) {
            return 'Grade 5';
        }
        if (preg_match('/(?:grade\s*(?:six|6)|g6\b|\b6\b)/i', $raw)) {
            return 'Grade 6';
        }

        return $raw;
    }

    /**
     * Normalize gender (Male, Female).
     */
    public function detectGender($raw): ?string
    {
        if (empty($raw)) {
            return null;
        }

        $rawStr = strtolower(trim((string)$raw));
        if (in_array($rawStr, ['m', 'male', 'boy', 'lalaki', 'man'], true) || str_starts_with($rawStr, 'm')) {
            return 'Male';
        }

        if (in_array($rawStr, ['f', 'female', 'girl', 'babae', 'woman'], true) || str_starts_with($rawStr, 'f')) {
            return 'Female';
        }

        return ucfirst($rawStr);
    }

    /**
     * Parse date of birth string or Excel serial number into Y-m-d.
     */
    public function detectDateOfBirth($raw): ?string
    {
        if (empty($raw)) {
            return null;
        }

        if ($raw instanceof \DateTimeInterface) {
            return $raw->format('Y-m-d');
        }

        try {
            if (is_numeric($raw) && (float)$raw > 1000) {
                return ExcelDate::excelToDateTimeObject((float)$raw)->format('Y-m-d');
            }

            return Carbon::parse(trim((string)$raw))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Intelligently detect Father, Mother, or Legal Guardian profiles and primary relationship.
     */
    public function detectParentDetails(array $data): array
    {
        // 1. Dedicated Father Fields
        $fatherName = $data['father_name'] ?? $data['fathers_name'] ?? $data['father'] ?? $data['name_of_father'] ?? $data['father_full_name'] ?? null;
        $fatherPhone = $data['father_mobi'] ?? $data['father_mobile'] ?? $data['father_phone'] ?? $data['father_contact'] ?? $data['fathers_contact'] ?? $data['fathers_mobile'] ?? $data['fathers_phone'] ?? null;
        $fatherEmail = $data['father_email'] ?? $data['fathers_email'] ?? null;

        // 2. Dedicated Mother Fields
        $motherName = $data['mother_name'] ?? $data['mothers_name'] ?? $data['mother'] ?? $data['name_of_mother'] ?? $data['mother_full_name'] ?? $data['maiden_name'] ?? null;
        $motherPhone = $data['mother_mobi'] ?? $data['mother_mobile'] ?? $data['mother_phone'] ?? $data['mother_contact'] ?? $data['mothers_contact'] ?? $data['mothers_mobile'] ?? $data['mothers_phone'] ?? null;
        $motherEmail = $data['mother_email'] ?? $data['mothers_email'] ?? null;

        // 3. Dedicated Guardian Fields
        $guardianSpecificName = $data['legal_guardian'] ?? $data['guardian_full_name'] ?? null;

        // 4. General / Common Fields
        $generalName = $data['guardian_name'] 
            ?? $data['parent_name'] 
            ?? $data['guardian'] 
            ?? $data['parent'] 
            ?? $data['names_of_parents'] 
            ?? $data['parents_school_record'] 
            ?? null;

        $generalPhone = $data['guardian_phone'] 
            ?? $data['guardian_mobi']
            ?? $data['guardian_mobile']
            ?? $data['parent_phone'] 
            ?? $data['contact'] 
            ?? $data['contact_'] 
            ?? $data['contact_number'] 
            ?? $data['mobile_number'] 
            ?? $data['mobile'] 
            ?? $data['phone'] 
            ?? null;

        $generalEmail = $data['guardian_email'] 
            ?? $data['parent_email'] 
            ?? $data['email_address'] 
            ?? $data['email'] 
            ?? null;

        $rawRelationship = $data['guardian_relationship'] 
            ?? $data['relationship'] 
            ?? $data['relation'] 
            ?? $data['guardian_relation'] 
            ?? $data['parent_relation'] 
            ?? $data['guardian_type'] 
            ?? $data['parent_type'] 
            ?? null;

        // Step A: Parse explicit relationship if provided
        $detectedRelationship = null;
        if (!empty($rawRelationship)) {
            $relLower = strtolower(trim((string)$rawRelationship));
            if (preg_match('/\b(father|dad|tatay|papa|ama)\b/i', $relLower)) {
                $detectedRelationship = 'Father';
            } elseif (preg_match('/\b(mother|mom|nanay|mama|ina)\b/i', $relLower)) {
                $detectedRelationship = 'Mother';
            } elseif (preg_match('/\b(guardian|legal guardian)\b/i', $relLower)) {
                $detectedRelationship = 'Legal Guardian';
            } elseif (preg_match('/\b(grandparent|grandmother|grandfather|lola|lolo)\b/i', $relLower)) {
                $detectedRelationship = 'Grandparent';
            } elseif (preg_match('/\b(aunt|tita)\b/i', $relLower)) {
                $detectedRelationship = 'Aunt';
            } elseif (preg_match('/\b(uncle|tito)\b/i', $relLower)) {
                $detectedRelationship = 'Uncle';
            } elseif (preg_match('/\b(sibling|sister|brother|ate|kuya)\b/i', $relLower)) {
                $detectedRelationship = 'Sibling';
            } else {
                $detectedRelationship = ucfirst($relLower);
            }
        }

        // Step B: Extract relationship embedded in general guardian name e.g. "Cliford Baldivino (Father)"
        if ($generalName && preg_match('/\s*[\(\[-]\s*(father|dad|tatay|papa)\s*[\)\]-]?/i', (string)$generalName)) {
            $detectedRelationship = 'Father';
            $generalName = trim(preg_replace('/\s*[\(\[-]\s*(father|dad|tatay|papa)\s*[\)\]-]?/i', '', (string)$generalName));
        } elseif ($generalName && preg_match('/\s*[\(\[-]\s*(mother|mom|nanay|mama)\s*[\)\]-]?/i', (string)$generalName)) {
            $detectedRelationship = 'Mother';
            $generalName = trim(preg_replace('/\s*[\(\[-]\s*(mother|mom|nanay|mama)\s*[\)\]-]?/i', '', (string)$generalName));
        } elseif ($generalName && preg_match('/\s*[\(\[-]\s*(guardian|legal guardian)\s*[\)\]-]?/i', (string)$generalName)) {
            $detectedRelationship = 'Legal Guardian';
            $generalName = trim(preg_replace('/\s*[\(\[-]\s*(guardian|legal guardian)\s*[\)\]-]?/i', '', (string)$generalName));
        }

        // Step C: If separate Father/Mother columns are provided, detect relationship automatically
        if (!empty($fatherName) && empty($motherName) && empty($detectedRelationship)) {
            $detectedRelationship = 'Father';
            if (empty($generalName)) {
                $generalName = $fatherName;
            }
        } elseif (!empty($motherName) && empty($fatherName) && empty($detectedRelationship)) {
            $detectedRelationship = 'Mother';
            if (empty($generalName)) {
                $generalName = $motherName;
            }
        } elseif (!empty($fatherName) && !empty($motherName) && empty($detectedRelationship)) {
            if (!empty($motherEmail)) {
                $detectedRelationship = 'Mother';
                if (empty($generalName)) {
                    $generalName = $motherName;
                }
            } elseif (!empty($fatherEmail)) {
                $detectedRelationship = 'Father';
                if (empty($generalName)) {
                    $generalName = $fatherName;
                }
            } elseif (!empty($motherPhone) && empty($fatherPhone)) {
                $detectedRelationship = 'Mother';
                if (empty($generalName)) {
                    $generalName = $motherName;
                }
            } else {
                $detectedRelationship = 'Father';
                if (empty($generalName)) {
                    $generalName = $fatherName;
                }
            }
        }

        // Step D: Detect combined names like "Cliford & Mae Baldivino" or "Allan & Archierina Reyes"
        if ($generalName && empty($fatherName) && empty($motherName)) {
            if (preg_match('/^(.+?)\s*(?:&|and|\/)\s*(.+)$/i', (string)$generalName, $matches)) {
                $left = trim($matches[1]);
                $right = trim($matches[2]);
                $rightParts = preg_split('/\s+/', $right);
                $sharedSurname = count($rightParts) > 1 ? end($rightParts) : ($data['last_name'] ?? '');

                $fatherName = count(preg_split('/\s+/', $left)) === 1 && $sharedSurname ? "{$left} {$sharedSurname}" : $left;
                $motherName = $right;

                if (empty($detectedRelationship)) {
                    $detectedRelationship = 'Father';
                }
            }
        }

        // Clean email helper
        $cleanEmail = function ($email) {
            $e = trim((string)$email);
            return filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : null;
        };

        $generalEmail = $cleanEmail($generalEmail);
        $fatherEmail = $cleanEmail($fatherEmail);
        $motherEmail = $cleanEmail($motherEmail);

        // Clean phone (take first number if multiple separated by / or spaces)
        $cleanPhone = function ($phone) {
            if (empty($phone)) {
                return null;
            }
            $p = trim((string)$phone);
            if (str_starts_with($p, '#')) {
                return null;
            }
            // If contains multiple e.g. "09102758371 / 09106547091", keep the clean string
            return $p !== '' ? $p : null;
        };

        $generalPhone = $cleanPhone($generalPhone);
        $fatherPhone = $cleanPhone($fatherPhone);
        $motherPhone = $cleanPhone($motherPhone);

        $fatherDob = $this->detectDateOfBirth(
            $data['father_birthday'] 
            ?? $data['father_dob'] 
            ?? $data['father_birthdate'] 
            ?? $data['fathers_birthday'] 
            ?? $data['fathers_dob'] 
            ?? $data['fathers_birthdate'] 
            ?? null
        );
        $motherDob = $this->detectDateOfBirth(
            $data['mother_birthday'] 
            ?? $data['mother_dob'] 
            ?? $data['mother_birthdate'] 
            ?? $data['mothers_birthday'] 
            ?? $data['mothers_dob'] 
            ?? $data['mothers_birthdate'] 
            ?? null
        );

        $fatherAddress = $data['father_address'] 
            ?? $data['father_home_address'] 
            ?? $data['fathers_address'] 
            ?? $data['fathers_home_address'] 
            ?? $data['father_addr'] 
            ?? $data['father_complete_address'] 
            ?? null;

        $motherAddress = $data['mother_address'] 
            ?? $data['mother_home_address'] 
            ?? $data['mothers_address'] 
            ?? $data['mothers_home_address'] 
            ?? $data['mother_addr'] 
            ?? $data['mother_complete_address'] 
            ?? null;

        $guardianAddress = $data['guardian_address']
            ?? $data['guardians_address']
            ?? $data['guardian_home_address']
            ?? $data['guardians_home_address']
            ?? null;

        $generalAddress = $data['address'] ?? $data['home_address'] ?? $data['residential_address'] ?? $data['complete_address'] ?? null;

        $fatherReligion = $data['father_religion'] ?? $data['fathers_religion'] ?? null;
        $fatherNationality = $data['father_nationality'] ?? $data['fathers_nationality'] ?? null;
        $fatherEducation = $data['father_education'] ?? $data['fathers_education'] ?? $data['father_educational_attainment'] ?? null;
        $fatherOccupation = $data['father_occupation'] ?? $data['fathers_occupation'] ?? null;
        $fatherEmployer = $data['father_employer'] ?? $data['fathers_employer'] ?? $data['father_company'] ?? $data['fathers_company'] ?? null;
        $fatherFb = $data['father_fb'] ?? $data['fathers_fb'] ?? $data['father_messenger'] ?? $data['fathers_messenger'] ?? null;

        $motherReligion = $data['mother_religion'] ?? $data['mothers_religion'] ?? null;
        $motherNationality = $data['mother_nationality'] ?? $data['mothers_nationality'] ?? null;
        $motherEducation = $data['mother_education'] ?? $data['mothers_education'] ?? $data['mother_educational_attainment'] ?? null;
        $motherOccupation = $data['mother_occupation'] ?? $data['mothers_occupation'] ?? null;
        $motherEmployer = $data['mother_employer'] ?? $data['mothers_employer'] ?? $data['mother_company'] ?? $data['mothers_company'] ?? null;
        $motherFb = $data['mother_fb'] ?? $data['mothers_fb'] ?? $data['mother_messenger'] ?? $data['mothers_messenger'] ?? null;

        $guardianOccupation = $data['guardian_occupation'] ?? $data['guardians_occupation'] ?? null;
        $guardianFb = $data['guardian_fb'] ?? $data['guardians_fb'] ?? $data['guardian_messenger'] ?? null;
        $guardianBirthday = $data['guardian_birthday'] ?? $data['guardian_dob'] ?? $data['guardian_birthdate'] ?? null;
        $guardianReligion = $data['guardian_religion'] ?? null;
        $guardianNationality = $data['guardian_nationality'] ?? null;
        $guardianEducation = $data['guardian_education'] ?? null;
        $guardianEmployer = $data['guardian_employer'] ?? $data['guardian_company'] ?? null;

        // Step E: Construct profiles
        $fatherProfile = !empty($fatherName) ? [
            'name'        => trim((string)$fatherName),
            'mobile'      => trim((string)($fatherPhone ?: ($detectedRelationship === 'Father' ? $generalPhone : ''))),
            'phone'       => trim((string)($fatherPhone ?: ($detectedRelationship === 'Father' ? $generalPhone : ''))),
            'email'       => $fatherEmail ?: ($detectedRelationship === 'Father' ? $generalEmail : null),
            'dob'         => $fatherDob,
            'birthdate'   => $fatherDob,
            'religion'    => !empty($fatherReligion) ? trim((string)$fatherReligion) : null,
            'nationality' => !empty($fatherNationality) ? trim((string)$fatherNationality) : null,
            'education'   => !empty($fatherEducation) ? trim((string)$fatherEducation) : null,
            'occupation'  => !empty($fatherOccupation) ? trim((string)$fatherOccupation) : null,
            'employer'    => !empty($fatherEmployer) ? trim((string)$fatherEmployer) : null,
            'company'     => !empty($fatherEmployer) ? trim((string)$fatherEmployer) : null,
            'address'     => !empty($fatherAddress) ? trim((string)$fatherAddress) : (!empty($generalAddress) ? trim((string)$generalAddress) : null),
            'fb'          => !empty($fatherFb) ? trim((string)$fatherFb) : null,
        ] : null;

        $motherProfile = !empty($motherName) ? [
            'name'        => trim((string)$motherName),
            'mobile'      => trim((string)($motherPhone ?: ($detectedRelationship === 'Mother' ? $generalPhone : ''))),
            'phone'       => trim((string)($motherPhone ?: ($detectedRelationship === 'Mother' ? $generalPhone : ''))),
            'email'       => $motherEmail ?: ($detectedRelationship === 'Mother' ? $generalEmail : null),
            'dob'         => $motherDob,
            'birthdate'   => $motherDob,
            'religion'    => !empty($motherReligion) ? trim((string)$motherReligion) : null,
            'nationality' => !empty($motherNationality) ? trim((string)$motherNationality) : null,
            'education'   => !empty($motherEducation) ? trim((string)$motherEducation) : null,
            'occupation'  => !empty($motherOccupation) ? trim((string)$motherOccupation) : null,
            'employer'    => !empty($motherEmployer) ? trim((string)$motherEmployer) : null,
            'company'     => !empty($motherEmployer) ? trim((string)$motherEmployer) : null,
            'address'     => !empty($motherAddress) ? trim((string)$motherAddress) : (!empty($generalAddress) ? trim((string)$generalAddress) : null),
            'fb'          => !empty($motherFb) ? trim((string)$motherFb) : null,
        ] : null;

        $guardianResolvedName = trim((string)($guardianSpecificName ?: ($detectedRelationship && !in_array($detectedRelationship, ['Father', 'Mother'], true) ? $generalName : '')));
        $guardianProfile = !empty($guardianResolvedName) ? [
            'name'         => $guardianResolvedName,
            'relationship' => $detectedRelationship ?: 'Legal Guardian',
            'mobile'       => trim((string)$generalPhone),
            'phone'        => trim((string)$generalPhone),
            'email'        => $generalEmail,
            'dob'          => $this->detectDateOfBirth($guardianBirthday),
            'birthdate'    => $this->detectDateOfBirth($guardianBirthday),
            'religion'     => !empty($guardianReligion) ? trim((string)$guardianReligion) : null,
            'nationality'  => !empty($guardianNationality) ? trim((string)$guardianNationality) : null,
            'education'    => !empty($guardianEducation) ? trim((string)$guardianEducation) : null,
            'occupation'   => !empty($guardianOccupation) ? trim((string)$guardianOccupation) : null,
            'employer'     => !empty($guardianEmployer) ? trim((string)$guardianEmployer) : null,
            'company'      => !empty($guardianEmployer) ? trim((string)$guardianEmployer) : null,
            'address'      => !empty($guardianAddress) ? trim((string)$guardianAddress) : (!empty($generalAddress) ? trim((string)$generalAddress) : null),
            'fb'           => !empty($guardianFb) ? trim((string)$guardianFb) : null,
        ] : null;

        // Resolve primary guardian contact fields
        $primaryName = $generalName;
        if (empty($primaryName)) {
            $primaryName = $detectedRelationship === 'Mother' 
                ? ($motherName ?: $fatherName) 
                : ($fatherName ?: $motherName);
        }

        $primaryPhone = $generalPhone;
        if (empty($primaryPhone)) {
            $primaryPhone = $detectedRelationship === 'Mother'
                ? ($motherPhone ?: $fatherPhone)
                : ($fatherPhone ?: $motherPhone);
        }

        $primaryEmail = $generalEmail;
        if (empty($primaryEmail)) {
            $primaryEmail = $detectedRelationship === 'Mother'
                ? ($motherEmail ?: $fatherEmail)
                : ($fatherEmail ?: $motherEmail);
        }

        $finalRelationship = $detectedRelationship ?: 'Legal Guardian';

        return [
            'name'             => $primaryName ? trim((string)$primaryName) : null,
            'email'            => $primaryEmail,
            'phone'            => $primaryPhone ? trim((string)$primaryPhone) : null,
            'relationship'     => $finalRelationship,
            'father_profile'   => $fatherProfile,
            'mother_profile'   => $motherProfile,
            'guardian_profile' => $guardianProfile,
        ];
    }
}
