<?php

namespace Tests\Feature\Admin;

use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentRegistrationSpreadsheetImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected SchoolYear $schoolYear;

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
            'name'       => '2026 - 2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-03-31',
            'is_current' => true,
        ]);
    }

    public function test_guest_cannot_parse_spreadsheet(): void
    {
        $file = UploadedFile::fake()->createWithContent('test.csv', "first_name,last_name\nJuan,Dela Cruz");

        $response = $this->postJson(route('admin.students.parse-spreadsheet'), [
            'spreadsheet' => $file,
        ]);

        $response->assertUnauthorized();
    }

    public function test_admin_can_parse_csv_and_get_mapped_registration_fields(): void
    {
        $csvContent = "student_num,first_name,middle_n,last_name,grade_le,gender,birthday,address,lrn,father_name,father_mobi,father_email,father_birthday,father_address,mother_name,mother_mobi,mother_email,mother_birthday,mother_address,parental_status,residency_status,home_ownership,previous_school,marketing_referral,dev_flags_physical,interview,psa\n"
            . "23-004,Dylan Clavis,B.,Baldivino,Grade 3,Male,2018-08-07,\"Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City\",427030230011,\"Cliford Bagor Baldivino\",09102758371,clifordbaldivino@gmail.com,1985-05-12,\"Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City\",\"Mae Baldivino\",09106547091,,1987-10-24,\"Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City\",\"Married Church\",\"With parents\",\"Owned\",\"Lipa Montessori\",\"Internet / Social Media\",\"Asthma triggers in cold weather\",\"yes\",\"yes\"";

        $tempPath = tempnam(sys_get_temp_dir(), 'csv_test_');
        file_put_contents($tempPath, $csvContent);

        $file = new UploadedFile($tempPath, 'cca_students.csv', 'text/csv', null, true);

        $response = $this->actingAs($this->admin)->postJson(route('admin.students.parse-spreadsheet'), [
            'spreadsheet' => $file,
        ]);

        if (file_exists($tempPath)) {
            @unlink($tempPath);
        }

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'total_records' => 1,
            ]);

        $data = $response->json();
        $this->assertCount(1, $data['records']);

        $record = $data['records'][0];
        $fields = $record['fields'];

        // Basic Info
        $this->assertEquals('Dylan Clavis', $fields['first_name']);
        $this->assertEquals('B.', $fields['middle_name']);
        $this->assertEquals('Baldivino', $fields['last_name']);
        $this->assertEquals('Grade 3', $fields['grade_level']);
        $this->assertEquals('Male', $fields['gender']);
        $this->assertEquals('2018-08-07', $fields['date_of_birth']);
        $this->assertEquals('23-004', $fields['student_number']);
        $this->assertEquals('427030230011', $fields['lrn']);
        $this->assertNotEmpty($fields['age_upon_enrollment']);

        // Family Directory
        $this->assertEquals('Cliford Bagor Baldivino', $fields['father_profile[name]']);
        $this->assertEquals('09102758371', $fields['father_profile[mobile]']);
        $this->assertEquals('clifordbaldivino@gmail.com', $fields['father_profile[email]']);
        $this->assertEquals('1985-05-12', $fields['father_profile[dob]']);
        $this->assertEquals('Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City', $fields['father_profile[address]']);

        $this->assertEquals('Mae Baldivino', $fields['mother_profile[name]']);
        $this->assertEquals('09106547091', $fields['mother_profile[mobile]']);
        $this->assertEquals('1987-10-24', $fields['mother_profile[dob]']);
        $this->assertEquals('Married in Church', $fields['parental_status']);

        // Residency & Referral
        $this->assertEquals('With parents', $fields['residency_status']);
        $this->assertEquals('Owned', $fields['home_ownership']);
        $this->assertEquals('Lipa Montessori', $fields['previous_school']);
        $this->assertEquals('Internet / Social Media', $fields['marketing_referral']);

        // Dev Flags
        $this->assertEquals('Asthma triggers in cold weather', $fields['dev_flags_physical']);

        // Document Checklist
        $this->assertEquals('yes', $fields['document_checklist[interview]']);
        $this->assertEquals('yes', $fields['document_checklist[psa]']);

        // Tab Counts
        $this->assertGreaterThan(0, $record['tab_counts']['basic']);
        $this->assertGreaterThan(0, $record['tab_counts']['family']);
        $this->assertGreaterThan(0, $record['tab_counts']['residency']);
        $this->assertGreaterThan(0, $record['tab_counts']['development']);
        $this->assertGreaterThan(0, $record['tab_counts']['checklist']);
    }

    public function test_multi_row_spreadsheet_returns_all_records(): void
    {
        $csvContent = "student_num,student_name,grade,birthday,gender\n"
            . "24-001,\"Baldivino, Dylan Clavis B.\",Grade 3,2018-08-07,Male\n"
            . "24-002,\"Napeas, James Calvin\",Grade 3,2018-04-18,Male\n"
            . "24-003,\"Santos, Maria Clara\",Kindergarten,2021-01-15,Female";

        $tempPath = tempnam(sys_get_temp_dir(), 'csv_multi_');
        file_put_contents($tempPath, $csvContent);

        $file = new UploadedFile($tempPath, 'students_multi.csv', 'text/csv', null, true);

        $response = $this->actingAs($this->admin)->postJson(route('admin.students.parse-spreadsheet'), [
            'spreadsheet' => $file,
        ]);

        if (file_exists($tempPath)) {
            @unlink($tempPath);
        }

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'total_records' => 3,
            ]);

        $records = $response->json('records');
        $this->assertCount(3, $records);

        $this->assertEquals('Dylan Clavis', $records[0]['fields']['first_name']);
        $this->assertEquals('Baldivino', $records[0]['fields']['last_name']);
        $this->assertEquals('Grade 3', $records[0]['fields']['grade_level']);

        $this->assertEquals('James Calvin', $records[1]['fields']['first_name']);
        $this->assertEquals('Napeas', $records[1]['fields']['last_name']);

        $this->assertEquals('Maria Clara', $records[2]['fields']['first_name']);
        $this->assertEquals('Santos', $records[2]['fields']['last_name']);
        $this->assertEquals('Kindergarten', $records[2]['fields']['grade_level']);
    }

    public function test_admin_can_parse_xlsx_spreadsheet(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Grade 1 Enrollees');

        $sheet->setCellValue('A1', 'ID Number');
        $sheet->setCellValue('B1', 'First Name');
        $sheet->setCellValue('C1', 'Last Name');
        $sheet->setCellValue('D1', 'Grade Level');
        $sheet->setCellValue('E1', 'Date of Birth');
        $sheet->setCellValue('F1', 'Father Name');
        $sheet->setCellValue('G1', 'Father Mobile');

        $sheet->setCellValue('A2', '26-001');
        $sheet->setCellValue('B2', 'Elijah');
        $sheet->setCellValue('C2', 'Manalo');
        $sheet->setCellValue('D2', 'Grade 1');
        $sheet->setCellValue('E2', '2020-03-25');
        $sheet->setCellValue('F2', 'Roberto Manalo');
        $sheet->setCellValue('G2', '09171234567');

        $tempPath = tempnam(sys_get_temp_dir(), 'xlsx_test_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        $file = new UploadedFile($tempPath, 'enrollees.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $response = $this->actingAs($this->admin)->postJson(route('admin.students.parse-spreadsheet'), [
            'spreadsheet' => $file,
        ]);

        if (file_exists($tempPath)) {
            @unlink($tempPath);
        }

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'total_records' => 1,
            ]);

        $record = $response->json('records.0.fields');
        $this->assertEquals('26-001', $record['student_number']);
        $this->assertEquals('Elijah', $record['first_name']);
        $this->assertEquals('Manalo', $record['last_name']);
        $this->assertEquals('Grade 1', $record['grade_level']);
        $this->assertEquals('2020-03-25', $record['date_of_birth']);
        $this->assertEquals('Roberto Manalo', $record['father_profile[name]']);
        $this->assertEquals('09171234567', $record['father_profile[mobile]']);
    }

    public function test_only_supported_fields_present_in_file_are_included(): void
    {
        $csvContent = "first_name,last_name,grade_level\nLucas,Reyes,Grade 2";

        $tempPath = tempnam(sys_get_temp_dir(), 'csv_partial_');
        file_put_contents($tempPath, $csvContent);

        $file = new UploadedFile($tempPath, 'partial.csv', 'text/csv', null, true);

        $response = $this->actingAs($this->admin)->postJson(route('admin.students.parse-spreadsheet'), [
            'spreadsheet' => $file,
        ]);

        if (file_exists($tempPath)) {
            @unlink($tempPath);
        }

        $response->assertOk();
        $fields = $response->json('records.0.fields');

        $this->assertArrayHasKey('first_name', $fields);
        $this->assertArrayHasKey('last_name', $fields);
        $this->assertArrayHasKey('grade_level', $fields);

        // Fields not present in file should not be populated
        $this->assertArrayNotHasKey('previous_school', $fields);
        $this->assertArrayNotHasKey('dev_flags_physical', $fields);
        $this->assertArrayNotHasKey('father_profile[name]', $fields);
    }
}
