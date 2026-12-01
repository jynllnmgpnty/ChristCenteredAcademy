<?php

namespace App\Services;

use App\Models\SchoolYear;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class StudentRegistrationImportParser
{
    /**
     * Map of form field names to their respective tabs in the Student Registration page.
     */
    protected const FIELD_TO_TAB = [
        'first_name'                            => 'basic',
        'middle_name'                           => 'basic',
        'last_name'                             => 'basic',
        'date_of_birth'                         => 'basic',
        'age_upon_enrollment'                   => 'basic',
        'gender'                                => 'basic',
        'address'                               => 'basic',
        'siblings_count'                        => 'basic',
        'student_number'                        => 'basic',
        'lrn'                                   => 'basic',
        'school_year_id'                        => 'basic',
        'grade_level'                           => 'basic',
        'payment_scheme'                        => 'basic',
        'date_enrolled'                         => 'basic',
        'remarks'                               => 'basic',

        'parental_status'                       => 'family',
        'father_profile[name]'                  => 'family',
        'father_profile[mobile]'                => 'family',
        'father_profile[dob]'                   => 'family',
        'father_profile[religion]'              => 'family',
        'father_profile[nationality]'           => 'family',
        'father_profile[education]'             => 'family',
        'father_profile[occupation]'            => 'family',
        'father_profile[employer]'              => 'family',
        'father_profile[address]'               => 'family',
        'father_profile[fb]'                    => 'family',
        'father_profile[email]'                 => 'family',

        'mother_profile[name]'                  => 'family',
        'mother_profile[mobile]'                => 'family',
        'mother_profile[dob]'                   => 'family',
        'mother_profile[religion]'              => 'family',
        'mother_profile[nationality]'           => 'family',
        'mother_profile[education]'             => 'family',
        'mother_profile[occupation]'            => 'family',
        'mother_profile[employer]'              => 'family',
        'mother_profile[address]'               => 'family',
        'mother_profile[fb]'                    => 'family',
        'mother_profile[email]'                 => 'family',

        'guardian_profile[name]'                => 'family',
        'guardian_profile[relationship]'        => 'family',
        'guardian_profile[mobile]'              => 'family',
        'guardian_profile[email]'               => 'family',
        'guardian_profile[occupation]'          => 'family',
        'guardian_profile[address]'             => 'family',
        'guardian_profile[fb]'                  => 'family',

        'residency_status'                      => 'residency',
        'home_ownership'                        => 'residency',
        'previous_school'                       => 'residency',
        'disciplinary_history'                  => 'residency',
        'marketing_referral'                    => 'residency',

        'dev_flags_physical'                    => 'development',
        'dev_flags_social'                      => 'development',
        'dev_flags_emotional'                   => 'development',
        'dev_flags_cognitive'                   => 'development',
        'dev_flags_speech'                      => 'development',

        'document_checklist[interview]'         => 'checklist',
        'document_checklist[psa]'               => 'checklist',
        'document_checklist[photos]'            => 'checklist',
        'document_checklist[sf9_kinder]'        => 'checklist',
        'document_checklist[eccd]'              => 'checklist',
        'document_checklist[kinder_certificate]' => 'checklist',
        'document_checklist[sf10_es]'           => 'checklist',
        'document_checklist[sf9_transferee]'    => 'checklist',
        'document_checklist[sf10_transferee]'   => 'checklist',
    ];

    /**
     * Dictionary mapping normalized spreadsheet header aliases to internal registration field keys.
     */
    protected const ALIAS_DICTIONARY = [
        // Tab 1: Basic Info
        'student_number' => [
            'student_number', 'student_num', 'student_no', 'stu_', 'stu', 'student_id',
            'id_number', 'id_no', 'stud_id', 'student_id_number', 'id', 'student_no_'
        ],
        'first_name' => [
            'first_name', 'firstname', 'first_name_mi', 'first_name_m_i', 'fname',
            'given_name', 'pupil_first_name', 'student_first_name'
        ],
        'middle_name' => [
            'middle_name', 'middle_n', 'middlename', 'middle_name_mi', 'middle_initial',
            'm_i', 'mi', 'mname', 'student_middle_name'
        ],
        'last_name' => [
            'last_name', 'lastname', 'surname', 'family_name', 'lname', 'pupil_last_name',
            'student_last_name'
        ],
        'student_name' => [
            'student_name', 'name', 'pupil_name', 'full_name', 'student_full_name', 'learner_name'
        ],
        'date_of_birth' => [
            'date_of_birth', 'birthday', 'dob', 'birthdate', 'birth_date', 'bday',
            'date_birth', 'student_dob', 'student_birthday', 'student_birthdate'
        ],
        'age_upon_enrollment' => [
            'age_upon_enrollment', 'age', 'student_age', 'enrollment_age', 'current_age'
        ],
        'gender' => [
            'gender', 'sex', 'student_gender', 'student_sex', 'kasarian'
        ],
        'address' => [
            'address', 'home_address', 'residential_address', 'complete_address',
            'residence', 'present_address', 'student_address', 'tirahan'
        ],
        'siblings_count' => [
            'siblings_count', 'siblings', 'number_of_siblings', 'no_of_siblings',
            'num_siblings', 'brothers_sisters', 'sibling_count'
        ],
        'lrn' => [
            'lrn', 'lrn_', 'lrn_number', 'lrn_no', 'learner_reference_number', 'deped_lrn'
        ],
        'school_year_id' => [
            'school_year_id', 'school_year', 'sy', 'academic_year', 'school_yr'
        ],
        'grade_level' => [
            'grade_level', 'grade_le', 'grade', 'year_level', 'class', 'level', 'enrolling_grade'
        ],
        'payment_scheme' => [
            'payment_scheme', 'scheme', 'payment_plan', 'plan', 'tuition_plan'
        ],
        'date_enrolled' => [
            'date_enrolled', 'enrollment_date', 'date_of_enrollment', 'enrolled_date', 'registration_date'
        ],
        'remarks' => [
            'remarks', 'notes', 'comments', 'special_notes', 'additional_notes'
        ],

        // Tab 2: Family Directory
        'parental_status' => [
            'parental_status', 'marital_status', 'parents_marital_status', 'parent_status',
            'parents_status', 'civil_status_parents'
        ],

        // Father Profile
        'father_profile[name]' => [
            'father_name', 'fathers_name', 'father', 'name_of_father', 'father_full_name',
            'tatay', 'ama', 'fathers_full_name'
        ],
        'father_profile[mobile]' => [
            'father_mobile', 'father_mobi', 'father_phone', 'fathers_mobile', 'father_contact',
            'fathers_phone', 'father_cellphone', 'fathers_contact', 'father_cel'
        ],
        'father_profile[dob]' => [
            'father_birthday', 'father_dob', 'father_birthdate', 'fathers_dob', 'fathers_birthday',
            'father_bday', 'fathers_birthdate'
        ],
        'father_profile[religion]' => [
            'father_religion', 'fathers_religion', 'father_faith'
        ],
        'father_profile[nationality]' => [
            'father_nationality', 'fathers_nationality', 'father_citizenship'
        ],
        'father_profile[education]' => [
            'father_education', 'fathers_education', 'father_educational_attainment',
            'father_attainment', 'father_highest_education'
        ],
        'father_profile[occupation]' => [
            'father_occupation', 'fathers_occupation', 'father_job', 'father_work', 'fathers_job'
        ],
        'father_profile[employer]' => [
            'father_employer', 'fathers_employer', 'father_company', 'father_employer_name', 'father_workplace'
        ],
        'father_profile[address]' => [
            'father_address', 'father_home_address', 'fathers_address', 'fathers_home_address',
            'father_addr', 'father_complete_address'
        ],
        'father_profile[fb]' => [
            'father_fb', 'father_facebook', 'fathers_fb', 'father_messenger', 'father_fb_account'
        ],
        'father_profile[email]' => [
            'father_email', 'fathers_email', 'father_mail', 'father_e_mail'
        ],

        // Mother Profile
        'mother_profile[name]' => [
            'mother_name', 'mothers_name', 'mother', 'name_of_mother', 'mother_full_name',
            'maiden_name', 'nanay', 'ina', 'mothers_full_name'
        ],
        'mother_profile[mobile]' => [
            'mother_mobile', 'mother_mobi', 'mother_phone', 'mothers_mobile', 'mother_contact',
            'mothers_phone', 'mother_cellphone', 'mothers_contact', 'mother_cel'
        ],
        'mother_profile[dob]' => [
            'mother_birthday', 'mother_dob', 'mother_birthdate', 'mothers_dob', 'mothers_birthday',
            'mother_bday', 'mothers_birthdate'
        ],
        'mother_profile[religion]' => [
            'mother_religion', 'mothers_religion', 'mother_faith'
        ],
        'mother_profile[nationality]' => [
            'mother_nationality', 'mothers_nationality', 'mother_citizenship'
        ],
        'mother_profile[education]' => [
            'mother_education', 'mothers_education', 'mother_educational_attainment',
            'mother_attainment', 'mother_highest_education'
        ],
        'mother_profile[occupation]' => [
            'mother_occupation', 'mothers_occupation', 'mother_job', 'mother_work', 'mothers_job'
        ],
        'mother_profile[employer]' => [
            'mother_employer', 'mothers_employer', 'mother_company', 'mother_employer_name', 'mother_workplace'
        ],
        'mother_profile[address]' => [
            'mother_address', 'mother_home_address', 'mothers_address', 'mothers_home_address',
            'mother_addr', 'mother_complete_address'
        ],
        'mother_profile[fb]' => [
            'mother_fb', 'mother_facebook', 'mothers_fb', 'mother_messenger', 'mother_fb_account'
        ],
        'mother_profile[email]' => [
            'mother_email', 'mothers_email', 'mother_mail', 'mother_e_mail'
        ],

        // Guardian Profile
        'guardian_profile[name]' => [
            'guardian_name', 'guardians_name', 'guardian', 'legal_guardian', 'parent_name',
            'guardian_full_name', 'primary_contact_name'
        ],
        'guardian_profile[relationship]' => [
            'guardian_relationship', 'relationship', 'relation', 'guardian_relation',
            'parent_relation', 'guardian_type', 'relationship_to_student'
        ],
        'guardian_profile[mobile]' => [
            'guardian_mobile', 'guardian_phone', 'guardian_mobi', 'guardian_contact',
            'parent_phone', 'guardian_cellphone', 'guardian_tel', 'primary_contact_phone'
        ],
        'guardian_profile[email]' => [
            'guardian_email', 'guardians_email', 'parent_email', 'guardian_mail', 'primary_contact_email'
        ],
        'guardian_profile[occupation]' => [
            'guardian_occupation', 'guardians_occupation', 'guardian_job', 'guardian_work'
        ],
        'guardian_profile[address]' => [
            'guardian_address', 'guardian_home_address', 'guardians_address', 'guardian_addr'
        ],
        'guardian_profile[fb]' => [
            'guardian_fb', 'guardian_facebook', 'guardians_fb', 'guardian_messenger'
        ],

        // Tab 3: Residency & Referral
        'residency_status' => [
            'residency_status', 'living_status', 'living_setup', 'residency', 'living_with'
        ],
        'home_ownership' => [
            'home_ownership', 'ownership', 'house_ownership', 'home_status', 'housing_status'
        ],
        'previous_school' => [
            'previous_school', 'last_school', 'last_school_attended', 'former_school',
            'school_origin', 'transferor_school'
        ],
        'disciplinary_history' => [
            'disciplinary_history', 'disciplinary_record', 'behavior_flags', 'disciplinary',
            'conduct_record', 'disciplinary_incidents'
        ],
        'marketing_referral' => [
            'marketing_referral', 'referral', 'marketing_metric', 'how_learned',
            'referral_source', 'how_did_you_hear', 'marketing_source'
        ],

        // Tab 4: Dev Flags
        'dev_flags_physical' => [
            'dev_flags_physical', 'physical_flags', 'allergies', 'medical_issues',
            'physical_challenges', 'medical_conditions', 'allergies_medical'
        ],
        'dev_flags_social' => [
            'dev_flags_social', 'social_flags', 'social_difficulties', 'social_challenges',
            'peer_relationships'
        ],
        'dev_flags_emotional' => [
            'dev_flags_emotional', 'emotional_flags', 'emotional_outbursts', 'behavioral_triggers',
            'temperament_flags'
        ],
        'dev_flags_cognitive' => [
            'dev_flags_cognitive', 'cognitive_flags', 'mental_difficulties', 'learning_difficulties',
            'academic_struggles'
        ],
        'dev_flags_speech' => [
            'dev_flags_speech', 'speech_flags', 'verbal_expression', 'speech_difficulties',
            'language_expression'
        ],

        // Tab 5: Document Checklist
        'document_checklist[interview]' => [
            'interview', 'doc_interview', 'interview_with_school_head', 'school_head_interview', 'screening_interview'
        ],
        'document_checklist[psa]' => [
            'psa', 'doc_psa', 'psa_birth_certificate', 'birth_certificate', 'birth_cert'
        ],
        'document_checklist[photos]' => [
            'photos', 'doc_photos', '2x2_photos', 'pictures', 'photos_white_background', '2x2_picture'
        ],
        'document_checklist[sf9_kinder]' => [
            'sf9_kinder', 'doc_sf9_kinder', 'kinder_report_card', 'sf9_kindergarten'
        ],
        'document_checklist[eccd]' => [
            'eccd', 'doc_eccd', 'eccd_checklist', 'eccd_card'
        ],
        'document_checklist[kinder_certificate]' => [
            'kinder_certificate', 'doc_kinder_certificate', 'completion_certificate', 'kinder_completion'
        ],
        'document_checklist[sf10_es]' => [
            'sf10_es', 'doc_sf10_es', 'sf10', 'form_137', 'sf10es', 'sf10_elementary'
        ],
        'document_checklist[sf9_transferee]' => [
            'sf9_transferee', 'doc_sf9_transferee', 'report_card_transferee', 'transferee_sf9'
        ],
        'document_checklist[sf10_transferee]' => [
            'sf10_transferee', 'doc_sf10_transferee', 'transcript_of_records', 'sf10transferee', 'transferee_sf10'
        ],
    ];

    /**
     * Parse an uploaded file object.
     */
    public function parseUploadedFile(UploadedFile $file): array
    {
        return $this->parseFile($file->getRealPath(), $file->getClientOriginalName());
    }

    /**
     * Parse a spreadsheet file path into structured records matching registration form fields.
     */
    public function parseFile(string $filePath, ?string $originalName = null): array
    {
        if (!file_exists($filePath)) {
            throw new \InvalidArgumentException("Spreadsheet file does not exist at: {$filePath}");
        }

        $ext = strtolower(pathinfo($originalName ?: $filePath, PATHINFO_EXTENSION));
        $readerType = match ($ext) {
            'xlsx' => 'Xlsx',
            'xls' => 'Xls',
            'csv', 'txt' => 'Csv',
            default => null,
        };

        $reader = $readerType ? IOFactory::createReader($readerType) : IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(false); // Enable formatted dates

        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $sheetTitle = $sheet->getTitle();

        // Detect default grade if sheet name hints at it e.g. "Grade 3", "Kinder"
        $sheetGradeHint = $this->normalizeGradeLevel($sheetTitle);

        $highestRow = $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

        if ($highestRow < 1 || $highestColumnIndex < 1) {
            return [
                'success' => false,
                'message' => 'The uploaded spreadsheet is empty.',
                'records' => [],
                'total_records' => 0,
            ];
        }

        // 1. Locate Header Row (scan top 10 rows for highest alias keyword score)
        $headerRowIndex = $this->findHeaderRow($sheet, $highestRow, $highestColumnIndex);
        if ($headerRowIndex === null) {
            return [
                'success' => false,
                'message' => 'Could not detect column headers in the spreadsheet. Please verify the header row format.',
                'records' => [],
                'total_records' => 0,
            ];
        }

        // 2. Map Column Indices to Registration Fields
        $columnMapping = [];
        $rawHeaders = [];
        $matchedHeaders = [];
        $unmatchedHeaders = [];

        for ($col = 1; $col <= $highestColumnIndex; $col++) {
            $cellValue = (string)$sheet->getCell([$col, $headerRowIndex])->getValue();
            $cleanedHeader = $this->cleanHeader($cellValue);

            if ($cleanedHeader === '') {
                continue;
            }

            $rawHeaders[$col] = trim($cellValue);
            $mappedField = $this->resolveFieldFromHeader($cleanedHeader);

            if ($mappedField) {
                $columnMapping[$col] = $mappedField;
                $matchedHeaders[] = [
                    'column' => $col,
                    'raw'    => trim($cellValue),
                    'field'  => $mappedField,
                    'tab'    => self::FIELD_TO_TAB[$mappedField] ?? 'basic',
                ];
            } else {
                $unmatchedHeaders[] = [
                    'column' => $col,
                    'raw'    => trim($cellValue),
                ];
            }
        }

        if (empty($columnMapping)) {
            return [
                'success' => false,
                'message' => 'No recognizable student registration fields found in the spreadsheet headers.',
                'records' => [],
                'total_records' => 0,
                'raw_headers' => array_values($rawHeaders),
            ];
        }

        // 3. Parse Data Rows
        $records = [];
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        $currentSyId = $schoolYears->firstWhere('is_current', true)?->id ?? $schoolYears->first()?->id;

        for ($row = $headerRowIndex + 1; $row <= $highestRow; $row++) {
            $rowRawData = [];
            $hasData = false;

            for ($col = 1; $col <= $highestColumnIndex; $col++) {
                if (!isset($columnMapping[$col])) {
                    continue;
                }

                $cell = $sheet->getCell([$col, $row]);
                $val = $this->extractCellValue($cell);

                if ($val !== null && trim((string)$val) !== '') {
                    $hasData = true;
                }
                $rowRawData[$columnMapping[$col]] = $val;
            }

            if (!$hasData) {
                continue;
            }

            // Build student registration record matching the 5 tabs
            $parsedRecord = $this->buildRecordFromRowData($rowRawData, $sheetGradeHint, $schoolYears, $currentSyId);

            if (!empty($parsedRecord['fields'])) {
                $records[] = $parsedRecord;
            }
        }

        return [
            'success'               => true,
            'filename'              => $originalName ?: basename($filePath),
            'sheet_title'           => $sheetTitle,
            'header_row'            => $headerRowIndex,
            'total_records'         => count($records),
            'matched_fields_count'  => count(array_unique(array_column($matchedHeaders, 'field'))),
            'matched_headers'       => $matchedHeaders,
            'unmatched_headers'     => $unmatchedHeaders,
            'records'               => $records,
        ];
    }

    /**
     * Find the best row candidate for headers by scoring matches against known aliases.
     */
    protected function findHeaderRow($sheet, int $maxRow, int $maxCol): ?int
    {
        $bestRow = null;
        $bestScore = 0;
        $scanLimit = min($maxRow, 10);

        for ($r = 1; $r <= $scanLimit; $r++) {
            $score = 0;
            for ($c = 1; $c <= $maxCol; $c++) {
                $cellVal = (string)$sheet->getCell([$c, $r])->getValue();
                $cleaned = $this->cleanHeader($cellVal);
                if ($cleaned !== '' && $this->resolveFieldFromHeader($cleaned) !== null) {
                    $score++;
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestRow = $r;
            }
        }

        return $bestScore >= 1 ? $bestRow : null;
    }

    /**
     * Clean and normalize a column header string into comparable slug.
     */
    public function cleanHeader(string $header): string
    {
        $h = strtolower(trim($header));
        // Remove special punctuation
        $h = preg_replace('/[#\(\)\[\]\{\}\.:;,\?\*\/\\\\]+/', ' ', $h);
        // Replace spaces, hyphens with single underscore
        $h = preg_replace('/[\s\-]+/', '_', trim($h));
        return trim($h, '_');
    }

    /**
     * Resolve a cleaned header to a registration field key using alias dictionary.
     */
    public function resolveFieldFromHeader(string $cleanedHeader): ?string
    {
        foreach (self::ALIAS_DICTIONARY as $field => $aliases) {
            if (in_array($cleanedHeader, $aliases, true)) {
                return $field;
            }
        }

        // Fuzzy fallback for close matches
        foreach (self::ALIAS_DICTIONARY as $field => $aliases) {
            foreach ($aliases as $alias) {
                if ($cleanedHeader === $alias || str_starts_with($cleanedHeader, $alias . '_') || str_ends_with($cleanedHeader, '_' . $alias)) {
                    return $field;
                }
            }
        }

        return null;
    }

    /**
     * Extract cell value taking into account date formatting and formula evaluation.
     */
    protected function extractCellValue(Cell $cell)
    {
        try {
            if (ExcelDate::isDateTime($cell)) {
                $val = $cell->getValue();
                if (is_numeric($val)) {
                    return ExcelDate::excelToDateTimeObject((float)$val)->format('Y-m-d');
                }
            }
        } catch (\Throwable) {
            // Fallback to standard value extraction
        }

        try {
            $calculated = $cell->getCalculatedValue();
            return $calculated !== null ? trim((string)$calculated) : null;
        } catch (\Throwable) {
            return trim((string)$cell->getValue());
        }
    }

    /**
     * Assemble mapped row data into normalized student registration form values.
     */
    protected function buildRecordFromRowData(array $raw, ?string $sheetGradeHint, $schoolYears, ?int $currentSyId): array
    {
        $fields = [];
        $tabCounts = [
            'basic'       => 0,
            'family'      => 0,
            'residency'   => 0,
            'development' => 0,
            'checklist'   => 0,
        ];

        // 1. Student Name Decomposition
        $firstName = $raw['first_name'] ?? null;
        $middleName = $raw['middle_name'] ?? null;
        $lastName = $raw['last_name'] ?? null;

        if (empty($firstName) && !empty($raw['student_name'])) {
            $decomp = $this->decomposeFullName($raw['student_name']);
            $firstName = $decomp['first_name'];
            $middleName = $decomp['middle_name'] ?: $middleName;
            $lastName = $decomp['last_name'];
        }

        // Check if first_name has trailing middle initial e.g. "Dylan Clavis B."
        if (!empty($firstName) && empty($middleName)) {
            $fnTokens = array_values(array_filter(preg_split('/\s+/', trim((string)$firstName))));
            if (count($fnTokens) > 1 && preg_match('/^[A-Z]\.?$/i', end($fnTokens))) {
                $middleName = array_pop($fnTokens);
                $firstName = implode(' ', $fnTokens);
            }
        }

        if (!empty($firstName)) {
            $fields['first_name'] = trim((string)$firstName);
        }
        if (!empty($middleName)) {
            $fields['middle_name'] = trim((string)$middleName);
        }
        if (!empty($lastName)) {
            $fields['last_name'] = trim((string)$lastName);
        }

        // 2. Date of Birth & Age
        $dob = $this->normalizeDate($raw['date_of_birth'] ?? null);
        if ($dob) {
            $fields['date_of_birth'] = $dob;
            $calcAge = Carbon::parse($dob)->age;
            if ($calcAge >= 0 && $calcAge < 100) {
                $fields['age_upon_enrollment'] = $calcAge;
            }
        }

        if (!empty($raw['age_upon_enrollment']) && empty($fields['age_upon_enrollment'])) {
            $rawAge = (int)preg_replace('/[^0-9]/', '', (string)$raw['age_upon_enrollment']);
            if ($rawAge > 0 && $rawAge < 100) {
                $fields['age_upon_enrollment'] = $rawAge;
            }
        }

        // 3. Gender
        $gender = $this->normalizeGender($raw['gender'] ?? null);
        if ($gender) {
            $fields['gender'] = $gender;
        }

        // 4. Residential Address
        $studentAddress = !empty($raw['address']) ? trim((string)$raw['address']) : null;
        if ($studentAddress) {
            $fields['address'] = $studentAddress;
        }

        // 5. Siblings Count
        if (isset($raw['siblings_count']) && trim((string)$raw['siblings_count']) !== '') {
            $fields['siblings_count'] = (int)preg_replace('/[^0-9]/', '', (string)$raw['siblings_count']);
        }

        // 6. Student Number & LRN
        if (!empty($raw['student_number'])) {
            $fields['student_number'] = trim((string)$raw['student_number']);
        }
        if (!empty($raw['lrn'])) {
            $cleanLrn = trim(preg_replace('/\s+/', '', (string)$raw['lrn']));
            if (!in_array(strtoupper($cleanLrn), ['N/A', 'NA', 'NONE', '0', '-'], true)) {
                $fields['lrn'] = $cleanLrn;
            }
        }

        // 7. Academic Year
        if (!empty($raw['school_year_id'])) {
            $syMatch = $this->matchSchoolYear($raw['school_year_id'], $schoolYears);
            if ($syMatch) {
                $fields['school_year_id'] = $syMatch;
            }
        } elseif ($currentSyId) {
            $fields['school_year_id'] = $currentSyId;
        }

        // 8. Grade Level
        $grade = $this->normalizeGradeLevel($raw['grade_level'] ?? $sheetGradeHint);
        if ($grade) {
            $fields['grade_level'] = $grade;
        }

        // 9. Payment Scheme
        $scheme = $this->normalizePaymentScheme($raw['payment_scheme'] ?? null);
        if ($scheme) {
            $fields['payment_scheme'] = $scheme;
        }

        // 10. Date Enrolled & Remarks
        if (!empty($raw['date_enrolled'])) {
            $de = $this->normalizeDate($raw['date_enrolled']);
            if ($de) {
                $fields['date_enrolled'] = $de;
            }
        }
        if (!empty($raw['remarks'])) {
            $fields['remarks'] = trim((string)$raw['remarks']);
        }

        // 11. Parental Marital Status
        if (!empty($raw['parental_status'])) {
            $fields['parental_status'] = $this->normalizeParentalStatus($raw['parental_status']);
        }

        // 12. Father Profile
        $hasFatherName = !empty($raw['father_profile[name]']);
        $hasFatherAddr = !empty($raw['father_profile[address]']);
        $fatherAddress = $hasFatherAddr ? trim((string)$raw['father_profile[address]']) : ($hasFatherName ? $studentAddress : null);
        $fatherFields = [
            'father_profile[name]'        => $raw['father_profile[name]'] ?? null,
            'father_profile[mobile]'      => $this->normalizePhone($raw['father_profile[mobile]'] ?? null),
            'father_profile[dob]'         => $this->normalizeDate($raw['father_profile[dob]'] ?? null),
            'father_profile[religion]'    => $raw['father_profile[religion]'] ?? null,
            'father_profile[nationality]' => $raw['father_profile[nationality]'] ?? null,
            'father_profile[education]'   => $raw['father_profile[education]'] ?? null,
            'father_profile[occupation]'  => $raw['father_profile[occupation]'] ?? null,
            'father_profile[employer]'    => $raw['father_profile[employer]'] ?? null,
            'father_profile[address]'     => $fatherAddress,
            'father_profile[fb]'          => $raw['father_profile[fb]'] ?? null,
            'father_profile[email]'       => $this->normalizeEmail($raw['father_profile[email]'] ?? null),
        ];
        foreach ($fatherFields as $k => $v) {
            if ($v !== null && trim((string)$v) !== '') {
                $fields[$k] = trim((string)$v);
            }
        }

        // 13. Mother Profile
        $hasMotherName = !empty($raw['mother_profile[name]']);
        $hasMotherAddr = !empty($raw['mother_profile[address]']);
        $motherAddress = $hasMotherAddr ? trim((string)$raw['mother_profile[address]']) : ($hasMotherName ? $studentAddress : null);
        $motherFields = [
            'mother_profile[name]'        => $raw['mother_profile[name]'] ?? null,
            'mother_profile[mobile]'      => $this->normalizePhone($raw['mother_profile[mobile]'] ?? null),
            'mother_profile[dob]'         => $this->normalizeDate($raw['mother_profile[dob]'] ?? null),
            'mother_profile[religion]'    => $raw['mother_profile[religion]'] ?? null,
            'mother_profile[nationality]' => $raw['mother_profile[nationality]'] ?? null,
            'mother_profile[education]'   => $raw['mother_profile[education]'] ?? null,
            'mother_profile[occupation]'  => $raw['mother_profile[occupation]'] ?? null,
            'mother_profile[employer]'    => $raw['mother_profile[employer]'] ?? null,
            'mother_profile[address]'     => $motherAddress,
            'mother_profile[fb]'          => $raw['mother_profile[fb]'] ?? null,
            'mother_profile[email]'       => $this->normalizeEmail($raw['mother_profile[email]'] ?? null),
        ];
        foreach ($motherFields as $k => $v) {
            if ($v !== null && trim((string)$v) !== '') {
                $fields[$k] = trim((string)$v);
            }
        }

        // 14. Guardian Profile
        $hasGuardianName = !empty($raw['guardian_profile[name]']);
        $hasGuardianAddr = !empty($raw['guardian_profile[address]']);
        $guardianAddress = $hasGuardianAddr ? trim((string)$raw['guardian_profile[address]']) : ($hasGuardianName ? $studentAddress : null);
        $guardianFields = [
            'guardian_profile[name]'         => $raw['guardian_profile[name]'] ?? null,
            'guardian_profile[relationship]' => $raw['guardian_profile[relationship]'] ?? null,
            'guardian_profile[mobile]'       => $this->normalizePhone($raw['guardian_profile[mobile]'] ?? null),
            'guardian_profile[email]'        => $this->normalizeEmail($raw['guardian_profile[email]'] ?? null),
            'guardian_profile[occupation]'   => $raw['guardian_profile[occupation]'] ?? null,
            'guardian_profile[address]'      => $guardianAddress,
            'guardian_profile[fb]'           => $raw['guardian_profile[fb]'] ?? null,
        ];
        foreach ($guardianFields as $k => $v) {
            if ($v !== null && trim((string)$v) !== '') {
                $fields[$k] = trim((string)$v);
            }
        }

        // 15. Residency & Referral
        if (!empty($raw['residency_status'])) {
            $fields['residency_status'] = $this->normalizeResidencyStatus($raw['residency_status']);
        }
        if (!empty($raw['home_ownership'])) {
            $fields['home_ownership'] = $this->normalizeHomeOwnership($raw['home_ownership']);
        }
        if (!empty($raw['previous_school'])) {
            $fields['previous_school'] = trim((string)$raw['previous_school']);
        }
        if (!empty($raw['disciplinary_history'])) {
            $fields['disciplinary_history'] = trim((string)$raw['disciplinary_history']);
        }
        if (!empty($raw['marketing_referral'])) {
            $fields['marketing_referral'] = $this->normalizeMarketingReferral($raw['marketing_referral']);
        }

        // 16. Dev Flags
        $devFlagKeys = [
            'dev_flags_physical',
            'dev_flags_social',
            'dev_flags_emotional',
            'dev_flags_cognitive',
            'dev_flags_speech',
        ];
        foreach ($devFlagKeys as $dfk) {
            if (!empty($raw[$dfk])) {
                $fields[$dfk] = trim((string)$raw[$dfk]);
            }
        }

        // 17. Document Checklist
        $checklistKeys = [
            'document_checklist[interview]',
            'document_checklist[psa]',
            'document_checklist[photos]',
            'document_checklist[sf9_kinder]',
            'document_checklist[eccd]',
            'document_checklist[kinder_certificate]',
            'document_checklist[sf10_es]',
            'document_checklist[sf9_transferee]',
            'document_checklist[sf10_transferee]',
        ];
        foreach ($checklistKeys as $chk) {
            if (isset($raw[$chk]) && trim((string)$raw[$chk]) !== '') {
                $fields[$chk] = $this->normalizeChecklistValue($raw[$chk]);
            }
        }

        // Compute tab counts
        foreach ($fields as $fieldName => $val) {
            $tab = self::FIELD_TO_TAB[$fieldName] ?? 'basic';
            if (isset($tabCounts[$tab])) {
                $tabCounts[$tab]++;
            }
        }

        // Build human-friendly summary
        $displayName = trim(($fields['first_name'] ?? '') . ' ' . ($fields['middle_name'] ?? '') . ' ' . ($fields['last_name'] ?? ''));
        if ($displayName === '') {
            $displayName = $fields['student_number'] ?? 'Student Record';
        }
        $summary = $displayName . (!empty($fields['grade_level']) ? " ({$fields['grade_level']})" : '');

        return [
            'summary'     => $summary,
            'display_name'=> $displayName,
            'tab_counts'  => $tabCounts,
            'fields'      => $fields,
        ];
    }

    /**
     * Smartly parse a combined full name into first, middle, last components.
     */
    public function decomposeFullName(string $fullName): array
    {
        $fullName = trim($fullName);
        $first = '';
        $middle = '';
        $last = '';

        if (str_contains($fullName, ',')) {
            // "Baldivino, Dylan Clavis B."
            [$l, $rest] = explode(',', $fullName, 2);
            $last = trim($l);
            $restTokens = array_values(array_filter(preg_split('/\s+/', trim($rest))));
            if (count($restTokens) > 1 && preg_match('/^[A-Z]\.?$/i', end($restTokens))) {
                $middle = array_pop($restTokens);
                $first = implode(' ', $restTokens);
            } else {
                $first = implode(' ', $restTokens);
            }
        } else {
            // "Dylan Clavis Baldivino" or "Dylan Clavis B. Baldivino"
            $tokens = array_values(array_filter(preg_split('/\s+/', $fullName)));
            if (count($tokens) >= 2) {
                $last = array_pop($tokens);
                if (count($tokens) > 1 && preg_match('/^[A-Z]\.?$/i', end($tokens))) {
                    $middle = array_pop($tokens);
                }
                $first = implode(' ', $tokens);
            } else {
                $first = $fullName;
            }
        }

        return [
            'first_name'  => $first,
            'middle_name' => $middle,
            'last_name'   => $last,
        ];
    }

    /**
     * Standardize date into Y-m-d format.
     */
    public function normalizeDate($raw): ?string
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
     * Standardize grade level string into standard CCA form options.
     */
    public function normalizeGradeLevel(?string $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }

        $raw = trim($raw);

        if (preg_match('/kinder/i', $raw)) {
            return 'Kindergarten';
        }
        for ($i = 1; $i <= 6; $i++) {
            if (preg_match("/(?:grade\s*(?:{$i}|" . $this->numberToWord($i) . ")|\bg{$i}\b|\b{$i}\b)/i", $raw)) {
                return "Grade {$i}";
            }
        }

        return $raw;
    }

    protected function numberToWord(int $num): string
    {
        return match ($num) {
            1 => 'one',
            2 => 'two',
            3 => 'three',
            4 => 'four',
            5 => 'five',
            6 => 'six',
            default => (string)$num,
        };
    }

    /**
     * Standardize gender to 'Male' or 'Female'.
     */
    public function normalizeGender($raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        $str = strtolower(trim((string)$raw));
        if (in_array($str, ['m', 'male', 'boy', 'lalaki', 'man'], true) || str_starts_with($str, 'm')) {
            return 'Male';
        }
        if (in_array($str, ['f', 'female', 'girl', 'babae', 'woman'], true) || str_starts_with($str, 'f')) {
            return 'Female';
        }
        return ucfirst($str);
    }

    /**
     * Standardize payment scheme ('installment', 'full_payment').
     */
    public function normalizePaymentScheme($raw): ?string
    {
        if (empty($raw)) {
            return 'installment';
        }
        $str = strtolower(trim((string)$raw));
        if (str_contains($str, 'full') || str_contains($str, 'annual') || str_contains($str, 'one-time')) {
            return 'full_payment';
        }
        return 'installment';
    }

    /**
     * Standardize parental status options.
     */
    public function normalizeParentalStatus($raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        $str = strtolower(trim((string)$raw));
        if (str_contains($str, 'church')) {
            return 'Married in Church';
        }
        if (str_contains($str, 'civil')) {
            return 'Married Civilly';
        }
        if (str_contains($str, 'living') || str_contains($str, 'together') || str_contains($str, 'cohab')) {
            return 'Living Together';
        }
        if (str_contains($str, 'separat')) {
            return 'Separated';
        }
        if (str_contains($str, 'annul')) {
            return 'Annulled';
        }
        if (str_contains($str, 'remar')) {
            return 'Remarried';
        }
        if (str_contains($str, 'widow')) {
            return 'Widowed';
        }
        return 'Other';
    }

    /**
     * Standardize living/residency setup options.
     */
    public function normalizeResidencyStatus($raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        $str = strtolower(trim((string)$raw));
        if (str_contains($str, 'parent')) {
            return 'With parents';
        }
        if (str_contains($str, 'sibling')) {
            return 'With siblings';
        }
        if (str_contains($str, 'grandparent') || str_contains($str, 'lola') || str_contains($str, 'lolo')) {
            return 'With grandparents';
        }
        if (str_contains($str, 'guardian') || str_contains($str, 'other')) {
            return 'With guardians / others';
        }
        return 'With parents';
    }

    /**
     * Standardize home ownership options.
     */
    public function normalizeHomeOwnership($raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        $str = strtolower(trim((string)$raw));
        if (str_contains($str, 'own')) {
            return 'Owned';
        }
        if (str_contains($str, 'rent')) {
            return 'Rented';
        }
        if (str_contains($str, 'relative')) {
            return 'Living with relatives';
        }
        return 'Other';
    }

    /**
     * Standardize marketing/referral channel options.
     */
    public function normalizeMarketingReferral($raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        $str = strtolower(trim((string)$raw));
        if (str_contains($str, 'tarp')) {
            return 'Tarpaulin';
        }
        if (str_contains($str, 'flyer') || str_contains($str, 'brochure')) {
            return 'Flyers';
        }
        if (str_contains($str, 'internet') || str_contains($str, 'facebook') || str_contains($str, 'fb') || str_contains($str, 'social')) {
            return 'Internet / Social Media';
        }
        if (str_contains($str, 'friend') || str_contains($str, 'neighbor') || str_contains($str, 'referral') || str_contains($str, 'word')) {
            return 'Friends / Neighbors';
        }
        if (str_contains($str, 'signage') || str_contains($str, 'drive') || str_contains($str, 'site')) {
            return 'Signage / Drive-by';
        }
        return 'Others';
    }

    /**
     * Normalize document checklist value to 'yes', 'no', or 'to_follow'.
     */
    public function normalizeChecklistValue($raw): string
    {
        if ($raw === null || $raw === '') {
            return 'no';
        }
        $str = strtolower(trim((string)$raw));
        if (in_array($str, ['yes', 'y', '1', 'true', 'received', 'complete', 'submitted', 'ok', 'checked'], true)) {
            return 'yes';
        }
        if (str_contains($str, 'follow') || in_array($str, ['tf', 'to_follow', 'pending', 'later'], true)) {
            return 'to_follow';
        }
        return 'no';
    }

    /**
     * Clean phone number string.
     */
    public function normalizePhone($raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        $p = trim((string)$raw);
        if (str_starts_with($p, '#')) {
            return null;
        }
        return $p !== '' ? $p : null;
    }

    /**
     * Clean email address.
     */
    public function normalizeEmail($raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        $e = trim((string)$raw);
        return filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : null;
    }

    /**
     * Match school year ID by name or id.
     */
    protected function matchSchoolYear($raw, $schoolYears): ?int
    {
        if (is_numeric($raw)) {
            $found = $schoolYears->firstWhere('id', (int)$raw);
            if ($found) {
                return $found->id;
            }
        }
        $clean = trim((string)$raw);
        $found = $schoolYears->first(function ($sy) use ($clean) {
            return strcasecmp($sy->name, $clean) === 0 || str_contains($sy->name, $clean);
        });

        if ($found) {
            return $found->id;
        }

        // Auto-match or register formatted school year e.g. "2026-2027"
        if (preg_match('/(\d{4})\s*[-–\/]\s*(\d{4})/', $clean, $m)) {
            $formattedName = "{$m[1]}-{$m[2]}";
            $created = \App\Models\SchoolYear::firstOrCreate(
                ['name' => $formattedName],
                [
                    'start_date' => "{$m[1]}-08-01",
                    'end_date'   => "{$m[2]}-05-31",
                    'is_current' => false,
                ]
            );
            $schoolYears->push($created);
            return $created->id;
        }

        return null;
    }
}
