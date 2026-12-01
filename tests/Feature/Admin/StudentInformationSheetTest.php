<?php

namespace Tests\Feature\Admin;

use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StudentInformationSheetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $schoolYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'       => 'System Admin',
            'first_name' => 'System',
            'last_name'  => 'Admin',
            'email'      => 'admin@ccalipacity.edu.ph',
            'password'   => bcrypt('password'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);
    }

    public function test_download_template_returns_all_official_headers(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.students.import.template'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $lines = explode("\n", trim($content));
        $this->assertNotEmpty($lines);

        $expectedHeaders = [
            'student_number', 'first_name', 'middle_name', 'last_name', 'grade_level', 'academic_year', 'gender',
            'date_of_birth', 'age_upon_enrollment', 'address', 'siblings_count', 'lrn', 'payment_scheme',
            'date_enrolled', 'remarks', 'parental_status', 'father_name', 'father_mobile', 'father_email',
            'father_birthday', 'father_religion', 'father_nationality', 'father_education', 'father_occupation',
            'father_employer', 'father_address', 'father_fb', 'mother_name', 'mother_mobile', 'mother_email',
            'mother_birthday', 'mother_religion', 'mother_nationality', 'mother_education', 'mother_occupation',
            'mother_employer', 'mother_address', 'mother_fb', 'guardian_name', 'guardian_relationship',
            'guardian_phone', 'guardian_email', 'guardian_occupation', 'guardian_address', 'guardian_fb',
            'residency_status', 'home_ownership', 'previous_school', 'disciplinary_history', 'marketing_referral',
            'dev_flags_physical', 'dev_flags_social', 'dev_flags_emotional', 'dev_flags_cognitive', 'dev_flags_speech',
            'interview', 'psa', 'photos', 'sf9_kinder', 'eccd', 'kinder_certificate', 'sf10_es', 'sf9_transferee', 'sf10_transferee'
        ];

        $headerLine = str_getcsv($lines[0]);
        // Strip BOM if present
        if (isset($headerLine[0])) {
            $headerLine[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headerLine[0]);
        }

        $this->assertCount(64, $expectedHeaders);
        $this->assertEquals($expectedHeaders, $headerLine);
    }

    public function test_information_sheet_view_renders_student_data_and_structure(): void
    {
        $student = Student::create([
            'school_year_id'        => $this->schoolYear->id,
            'student_number'        => '23-004',
            'first_name'            => 'Dylan Clavis',
            'middle_name'           => 'B.',
            'last_name'             => 'Baldivino',
            'grade_level'           => 'Grade 3',
            'gender'                => 'Male',
            'date_of_birth'         => '2018-08-07',
            'age_upon_enrollment'   => 8,
            'address'               => 'Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City',
            'siblings_count'        => 1,
            'lrn'                   => '427030230011',
            'payment_scheme'        => 'installment',
            'date_enrolled'         => '2026-06-15',
            'parental_status'       => 'Married in Church',
            'residency_status'      => 'Parents',
            'home_ownership'        => 'Owned',
            'previous_school'       => 'Inosluban Central School',
            'disciplinary_history'  => 'None',
            'marketing_referral'    => 'tarpaulin',
            'dev_flags_physical'    => 'Mild asthma during cold season',
            'dev_flags_social'      => 'Friendly and cooperative',
            'dev_flags_emotional'   => 'Well-adjusted',
            'dev_flags_cognitive'   => 'Good in mathematics',
            'dev_flags_speech'      => 'Clear speech',
            'father_profile'        => [
                'name'        => 'Cliford Bagor Baldivino',
                'mobile'      => '09102758371',
                'email'       => 'clifordbaldivino@gmail.com',
                'birthdate'   => '1985-05-12',
                'religion'    => 'Roman Catholic',
                'nationality' => 'Filipino',
                'education'   => 'College Graduate',
                'occupation'  => 'Mechanical Engineer',
                'employer'    => 'Nestle Philippines',
                'address'     => 'Inosluban, Lipa City',
                'fb'          => 'fb.com/cliford',
            ],
            'mother_profile'        => [
                'name'        => 'Maria Garcia Baldivino',
                'mobile'      => '09187654321',
                'email'       => 'maria.baldivino@gmail.com',
                'birthdate'   => '1987-09-20',
                'religion'    => 'Roman Catholic',
                'nationality' => 'Filipino',
                'education'   => 'College Graduate',
                'occupation'  => 'Teacher',
                'employer'    => 'DepEd',
                'address'     => 'Inosluban, Lipa City',
                'fb'          => 'fb.com/maria',
            ],
            'guardian_profile'      => [
                'name'         => 'Rosa Baldivino',
                'phone'        => '09191234567',
                'relationship' => 'Grandmother',
            ],
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.students.information-sheet', $student));

        $response->assertStatus(200);
        $response->assertSee('STUDENT INFORMATION SHEET');
        $response->assertSee('Christ Centered Academy of Lipa City Inc.');
        $response->assertSee('Dylan Clavis');
        $response->assertSee('Baldivino');
        $response->assertSee('23-004');
        $response->assertSee('427030230011');
        $response->assertSee('Cliford Bagor Baldivino');
        $response->assertSee('Maria Garcia Baldivino');
        $response->assertSee('Rosa Baldivino');
        $response->assertSee('Nestle Philippines');
        $response->assertSee('Mild asthma during cold season');
        $response->assertSee('Inosluban Central School');
        $response->assertSee('Date of enrollment:');
        $response->assertDontSee('June 15, 2026');
        $response->assertSee('Page 1 of 2');
        $response->assertSee('Page 2 of 2');
    }

    public function test_student_profile_renders_official_sheet_tab_as_primary(): void
    {
        $student = Student::create([
            'school_year_id' => $this->schoolYear->id,
            'student_number' => '23-005',
            'first_name'     => 'Hannah',
            'last_name'      => 'Santos',
            'grade_level'    => 'Kindergarten',
            'gender'         => 'Female',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.students.show', $student));

        $response->assertStatus(200);
        $response->assertSee('Official Information Sheet');
        $response->assertSee('id="paneSheet"', false);
        $response->assertSee('sis-sheet-wrapper');
        $response->assertSee(route('admin.students.information-sheet', $student));
        $response->assertSee('profile-avatar-box', false);
        $response->assertSee('overflow: hidden', false);
        $response->assertSee('3.5px solid #ffde1b', false);
        $response->assertDontSee('<span>Cashier Closing</span>', false);
    }

    public function test_csv_import_populates_extended_profile_and_displays_on_information_sheet(): void
    {
        $headers = [
            'student_number', 'first_name', 'middle_name', 'last_name', 'grade_level', 'gender',
            'date_of_birth', 'age_upon_enrollment', 'address', 'siblings_count', 'lrn', 'payment_scheme',
            'date_enrolled', 'remarks', 'parental_status', 'father_name', 'father_mobile', 'father_email',
            'father_birthday', 'father_religion', 'father_nationality', 'father_education', 'father_occupation',
            'father_employer', 'father_address', 'father_fb', 'mother_name', 'mother_mobile', 'mother_email',
            'mother_birthday', 'mother_religion', 'mother_nationality', 'mother_education', 'mother_occupation',
            'mother_employer', 'mother_address', 'mother_fb', 'guardian_name', 'guardian_relationship',
            'guardian_phone', 'guardian_email', 'guardian_occupation', 'guardian_address', 'guardian_fb',
            'residency_status', 'home_ownership', 'previous_school', 'disciplinary_history', 'marketing_referral',
            'dev_flags_physical', 'dev_flags_social', 'dev_flags_emotional', 'dev_flags_cognitive', 'dev_flags_speech',
            'interview', 'psa', 'photos', 'sf9_kinder', 'eccd', 'kinder_certificate', 'sf10_es', 'sf9_transferee', 'sf10_transferee'
        ];

        $row1 = [
            '23-006', 'Lucas', 'M.', 'Mercado', 'Grade 2', 'Male',
            '2018-03-15', '8', 'Poblacion, Lipa City', '2', '427030230099', 'annual',
            '2026-06-10', 'Early enrollee', 'Married Civilly', 'Juan Mercado', '09170000001', 'juan.m@example.com',
            '1982-01-01', 'Christian', 'Filipino', 'College Graduate', 'Civil Engineer',
            'Mercado Builders', 'Poblacion, Lipa City', 'fb.com/juanm', 'Elena Mercado', '09170000002', 'elena.m@example.com',
            '1984-02-02', 'Christian', 'Filipino', 'College Graduate', 'Pharmacist',
            'Mercury Drug', 'Poblacion, Lipa City', 'fb.com/elenam', 'Juan Mercado', 'Father',
            '09170000001', 'juan.m@example.com', 'Civil Engineer', 'Poblacion, Lipa City', 'fb.com/juanm',
            'Parents', 'Owned', 'St. Joseph Academy', 'None', 'flyers',
            'Peanut allergy', 'Outgoing', 'Calm', 'Excellent in reading', 'Fluent',
            'yes', 'yes', 'yes', 'yes', 'no', 'no', 'no', 'no', 'no'
        ];

        $csvLines = [
            implode(',', $headers),
            implode(',', array_map(fn($v) => '"' . str_replace('"', '""', $v) . '"', $row1)),
        ];

        $file = UploadedFile::fake()->createWithContent('official_roster.csv', implode("\n", $csvLines));

        $importResponse = $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $importResponse->assertRedirect(route('admin.students.index'));

        $student = Student::where('student_number', '23-006')->first();
        $this->assertNotNull($student);
        $this->assertEquals('Lucas', $student->first_name);
        $this->assertEquals('Mercado', $student->last_name);
        $this->assertEquals(8, $student->age_upon_enrollment);
        $this->assertEquals('Married Civilly', $student->parental_status);
        $this->assertEquals('Owned', $student->home_ownership);
        $this->assertEquals('flyers', $student->marketing_referral);
        $this->assertEquals('Peanut allergy', $student->dev_flags_physical);
        $this->assertEquals('Juan Mercado', $student->father_profile['name'] ?? null);
        $this->assertEquals('Mercury Drug', $student->mother_profile['employer'] ?? null);

        // Check that information sheet renders this imported student
        $sheetResponse = $this->actingAs($this->admin)->get(route('admin.students.information-sheet', $student));
        $sheetResponse->assertStatus(200);
        $sheetResponse->assertSee('Lucas');
        $sheetResponse->assertSee('Mercado');
        $sheetResponse->assertSee('Peanut allergy');
        $sheetResponse->assertSee('Mercury Drug');
    }

    public function test_bulk_import_automatically_links_student_to_specified_academic_year(): void
    {
        // Define a CSV with explicit academic_year column
        $csvContent = implode("\n", [
            'student_number,first_name,last_name,grade_level,academic_year,gender',
            '25-101,Aaron,Tan,Grade 1,2026-2027,Male',
            '25-102,Beatriz,Lim,Grade 2,2025-2026,Female',
            '25-103,Carlo,Dizon,Grade 3,"2024 - 2025",Male',
            '25-104,Danica,Cruz,Grade 4,,Female',
        ]);

        $file = UploadedFile::fake()->createWithContent('academic_years.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('admin.students.index'));

        // Student 1: Aaron Tan -> Existing 2026-2027
        $s1 = Student::where('student_number', '25-101')->first();
        $this->assertNotNull($s1);
        $this->assertEquals($this->schoolYear->id, $s1->school_year_id);
        $this->assertEquals('2026-2027', $s1->schoolYear->name);

        // Student 2: Beatriz Lim -> Auto-created 2025-2026
        $s2 = Student::where('student_number', '25-102')->first();
        $this->assertNotNull($s2);
        $sy2025 = SchoolYear::where('name', '2025-2026')->first();
        $this->assertNotNull($sy2025);
        $this->assertEquals($sy2025->id, $s2->school_year_id);

        // Student 3: Carlo Dizon -> Whitespace normalized "2024 - 2025" -> 2024-2025
        $s3 = Student::where('student_number', '25-103')->first();
        $this->assertNotNull($s3);
        $sy2024 = SchoolYear::where('name', '2024-2025')->first();
        $this->assertNotNull($sy2024);
        $this->assertEquals($sy2024->id, $s3->school_year_id);

        // Student 4: Danica Cruz -> Empty academic_year -> Fallback to currentSchoolYearId
        $s4 = Student::where('student_number', '25-104')->first();
        $this->assertNotNull($s4);
        $this->assertEquals($this->schoolYear->id, $s4->school_year_id);
    }
}


