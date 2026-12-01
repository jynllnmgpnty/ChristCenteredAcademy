<?php

namespace Tests\Feature\Admin;

use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StudentImportTest extends TestCase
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

    public function test_import_students_saves_parent_information(): void
    {
        $csvContent = implode("\n", [
            'student_number,first_name,last_name,grade_level,guardian_name,guardian_email,guardian_phone,guardian_relationship',
            'STU-2026-9001,Nathan,Cruz,Grade 3,Maria Cruz,maria.cruz@gmail.com,09171234567,Mother',
            'STU-2026-9002,Sophia,Reyes,Grade 1,Allan Reyes,allan.reyes@gmail.com,09181234567,Father',
        ]);

        $file = UploadedFile::fake()->createWithContent('students.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('admin.students.index'));
        $response->assertSessionHas('success');

        $student1 = Student::where('student_number', 'STU-2026-9001')->first();
        $this->assertNotNull($student1);
        $this->assertEquals('Nathan', $student1->first_name);
        $this->assertEquals('Cruz', $student1->last_name);
        $this->assertEquals('Grade 3', $student1->grade_level);
        $this->assertEquals('Maria Cruz', $student1->guardian_name);
        $this->assertEquals('maria.cruz@gmail.com', $student1->guardian_email);
        $this->assertEquals('09171234567', $student1->guardian_phone);
        $this->assertEquals('Mother', $student1->guardian_relationship);
        $this->assertEquals($this->schoolYear->id, $student1->school_year_id);
        $this->assertEquals('enrolled', $student1->enrollment_status);
        $this->assertEquals('pending_invite', $student1->portal_status);

        // Verify Registration Hub accessors resolve parent info
        $this->assertEquals('maria.cruz@gmail.com', $student1->sis_guardian_email);
        $this->assertEquals('Maria Cruz', $student1->sis_guardian_name);
        $this->assertEquals('09171234567', $student1->sis_guardian_phone);
        $this->assertEquals('Mother', $student1->sis_guardian_relationship);

        $student2 = Student::where('student_number', 'STU-2026-9002')->first();
        $this->assertNotNull($student2);
        $this->assertEquals('Allan Reyes', $student2->guardian_name);
        $this->assertEquals('allan.reyes@gmail.com', $student2->guardian_email);
        $this->assertEquals('Father', $student2->guardian_relationship);
    }

    public function test_import_students_supports_parent_alias_headers(): void
    {
        $csvContent = implode("\n", [
            'student_number,first_name,last_name,grade_level,parent_name,parent_email,contact,relationship',
            'STU-2026-9003,Lucas,Santos,Grade 2,Elena Santos,elena.santos@gmail.com,09201234567,Guardian',
        ]);

        $file = UploadedFile::fake()->createWithContent('students_alias.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('admin.students.index'));
        $student = Student::where('student_number', 'STU-2026-9003')->first();
        $this->assertNotNull($student);
        $this->assertEquals('Elena Santos', $student->guardian_name);
        $this->assertEquals('elena.santos@gmail.com', $student->guardian_email);
        $this->assertEquals('09201234567', $student->guardian_phone);
        $this->assertEquals('Legal Guardian', $student->guardian_relationship);
    }

    public function test_import_detects_gender_from_various_inputs(): void
    {
        $csvContent = implode("\n", [
            'student_number,first_name,last_name,grade_level,gender',
            'STU-GEN-0001,Juan,Dela Cruz,Grade 1,M',
            'STU-GEN-0002,Maria,Santos,Grade 2,female',
            'STU-GEN-0003,Pedro,Reyes,Grade 3,boy',
            'STU-GEN-0004,Ana,Garcia,Grade 4,girl',
        ]);

        $file = UploadedFile::fake()->createWithContent('genders.csv', $csvContent);

        $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $this->assertEquals('Male', Student::where('student_number', 'STU-GEN-0001')->value('gender'));
        $this->assertEquals('Female', Student::where('student_number', 'STU-GEN-0002')->value('gender'));
        $this->assertEquals('Male', Student::where('student_number', 'STU-GEN-0003')->value('gender'));
        $this->assertEquals('Female', Student::where('student_number', 'STU-GEN-0004')->value('gender'));
    }

    public function test_import_detects_father_or_mother_from_dedicated_columns_and_populates_profiles(): void
    {
        $csvContent = implode("\n", [
            'student_number,first_name,last_name,grade_level,father_name,father_mobile,father_email,mother_name,mother_mobile,mother_email',
            'STU-FAM-0001,Dylan Clavis,Baldivino,Grade 3,Cliford Baldivino,09102758371,cliford@gmail.com,Mae Baldivino,09106547091,mae@gmail.com',
            'STU-FAM-0002,Josh Gabriel,Atienza,Grade 2,Eugene Atienza,09912965428,eugene@gmail.com,,,',
            'STU-FAM-0003,Jayde Gabrielle,Carandang,Grade 2,,,,Judee Carandang,09686597503,judee@gmail.com',
        ]);

        $file = UploadedFile::fake()->createWithContent('family.csv', $csvContent);

        $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        // Student 1: Both father and mother provided, mother has email so mother is primary contact
        $s1 = Student::where('student_number', 'STU-FAM-0001')->first();
        $this->assertNotNull($s1);
        $this->assertEquals('Mother', $s1->guardian_relationship);
        $this->assertEquals('Mae Baldivino', $s1->guardian_name);
        $this->assertEquals('mae@gmail.com', $s1->guardian_email);
        $this->assertNotNull($s1->father_profile);
        $this->assertEquals('Cliford Baldivino', $s1->father_profile['name']);
        $this->assertEquals('cliford@gmail.com', $s1->father_profile['email']);
        $this->assertNotNull($s1->mother_profile);
        $this->assertEquals('Mae Baldivino', $s1->mother_profile['name']);

        // Student 2: Only father provided -> Father detected
        $s2 = Student::where('student_number', 'STU-FAM-0002')->first();
        $this->assertNotNull($s2);
        $this->assertEquals('Father', $s2->guardian_relationship);
        $this->assertEquals('Eugene Atienza', $s2->guardian_name);
        $this->assertEquals('eugene@gmail.com', $s2->guardian_email);
        $this->assertEquals('Eugene Atienza', $s2->father_profile['name']);

        // Student 3: Only mother provided -> Mother detected
        $s3 = Student::where('student_number', 'STU-FAM-0003')->first();
        $this->assertNotNull($s3);
        $this->assertEquals('Mother', $s3->guardian_relationship);
        $this->assertEquals('Judee Carandang', $s3->guardian_name);
        $this->assertEquals('judee@gmail.com', $s3->guardian_email);
        $this->assertEquals('Judee Carandang', $s3->mother_profile['name']);
    }

    public function test_import_detects_father_or_mother_from_embedded_name(): void
    {
        $csvContent = implode("\n", [
            'student_number,first_name,last_name,grade_level,guardian_name,guardian_email',
            'STU-EMB-0001,Ethan,Reyes,Grade 3,Allan Reyes (Father),allan@gmail.com',
            'STU-EMB-0002,Chloe,Mendoza,Grade 1,Patricia Mendoza - Mother,patricia@gmail.com',
        ]);

        $file = UploadedFile::fake()->createWithContent('embedded.csv', $csvContent);

        $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $s1 = Student::where('student_number', 'STU-EMB-0001')->first();
        $this->assertNotNull($s1);
        $this->assertEquals('Allan Reyes', $s1->guardian_name);
        $this->assertEquals('Father', $s1->guardian_relationship);

        $s2 = Student::where('student_number', 'STU-EMB-0002')->first();
        $this->assertNotNull($s2);
        $this->assertEquals('Patricia Mendoza', $s2->guardian_name);
        $this->assertEquals('Mother', $s2->guardian_relationship);
    }

    public function test_import_detects_dob_and_single_student_name(): void
    {
        $csvContent = implode("\n", [
            'student_number,student_name,grade_level,birthday,gender,address',
            'STU-SPLIT-0001,"Baldivino, Dylan Clavis B.",Grade 3,2018-08-07,Male,"Inosluban, Lipa City"',
        ]);

        $file = UploadedFile::fake()->createWithContent('single_name.csv', $csvContent);

        $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $s = Student::where('student_number', 'STU-SPLIT-0001')->first();
        $this->assertNotNull($s);
        $this->assertEquals('Dylan Clavis', $s->first_name);
        $this->assertEquals('Baldivino', $s->last_name);
        $this->assertEquals('B.', $s->middle_name);
        $this->assertEquals('2018-08-07', $s->date_of_birth->format('Y-m-d'));
        $this->assertEquals('Male', $s->gender);
        $this->assertEquals('Inosluban, Lipa City', $s->address);
    }

    public function test_import_with_user_exact_headers_and_verify_edit_page_reflects_all_information(): void
    {
        $csvContent = implode("\n", [
            'student_num,first_name,middle_n,last_name,grade_le,gender,birthday,address,lrn,father_name,father_mobi,father_email,father_birthday,mother_name,mother_mobi,mother_email,mother_birthday,guardian_name,guardian_phone',
            '23-004,Dylan Clavis,B.,Baldivino,Grade 3,Male,2018-08-07,"Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City",427030230011,Cliford Bagor Baldivino,09102758371,clifordbaldivino@gmail.com,1985-05-12,Mae Baldivino,09106547091,,1987-10-24,,',
        ]);

        $file = UploadedFile::fake()->createWithContent('baldivino.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('admin.students.index'));

        $student = Student::where('student_number', '23-004')->first();
        $this->assertNotNull($student);
        $this->assertEquals('Dylan Clavis', $student->first_name);
        $this->assertEquals('B.', $student->middle_name);
        $this->assertEquals('Baldivino', $student->last_name);
        $this->assertEquals('Grade 3', $student->grade_level);
        $this->assertEquals('Male', $student->gender);
        $this->assertEquals('2018-08-07', $student->date_of_birth->format('Y-m-d'));
        $this->assertEquals('Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City', $student->address);
        $this->assertEquals('427030230011', $student->lrn);

        // Father & Mother profiles
        $this->assertNotNull($student->father_profile);
        $this->assertEquals('Cliford Bagor Baldivino', $student->father_profile['name']);
        $this->assertEquals('09102758371', $student->father_profile['mobile']);
        $this->assertEquals('clifordbaldivino@gmail.com', $student->father_profile['email']);
        $this->assertEquals('1985-05-12', $student->father_profile['dob']);

        $this->assertNotNull($student->mother_profile);
        $this->assertEquals('Mae Baldivino', $student->mother_profile['name']);
        $this->assertEquals('09106547091', $student->mother_profile['mobile']);
        $this->assertEquals('1987-10-24', $student->mother_profile['dob']);

        // Primary parent contact
        $this->assertEquals('Cliford Bagor Baldivino', $student->guardian_name);
        $this->assertEquals('Father', $student->guardian_relationship);
        $this->assertEquals('clifordbaldivino@gmail.com', $student->guardian_email);
        $this->assertEquals('09102758371', $student->guardian_phone);

        // Now verify Edit Registration Page reflects ALL of this information!
        $editResponse = $this->actingAs($this->admin)->get(route('admin.students.edit', $student));
        $editResponse->assertOk();

        // 1. Basic Info tab assertions
        $editResponse->assertSee('value="Dylan Clavis"', false);
        $editResponse->assertSee('value="B."', false);
        $editResponse->assertSee('value="Baldivino"', false);
        $editResponse->assertSee('value="2018-08-07"', false);
        $editResponse->assertSee('value="Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City"', false);
        $editResponse->assertSee('value="427030230011"', false);
        $editResponse->assertSee('<option value="Male" selected>Male</option>', false);

        // 2. Family Directory tab assertions
        $editResponse->assertSee('value="Cliford Bagor Baldivino"', false);
        $editResponse->assertSee('value="09102758371"', false);
        $editResponse->assertSee('value="clifordbaldivino@gmail.com"', false);
        $editResponse->assertSee('value="1985-05-12"', false);

        $editResponse->assertSee('value="Mae Baldivino"', false);
        $editResponse->assertSee('value="09106547091"', false);
        $editResponse->assertSee('value="1987-10-24"', false);
    }

    public function test_admin_can_download_student_import_template(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.students.import.template'));

        $response->assertOk();
        $response->assertHeader('Content-Disposition', 'attachment; filename="cca_student_import_template.csv"');

        $content = $response->streamedContent();
        $this->assertStringContainsString('student_number', $content);
        $this->assertStringContainsString('father_name', $content);
        $this->assertStringContainsString('mother_name', $content);
        $this->assertStringContainsString('guardian_name', $content);
        $this->assertStringContainsString('residency_status', $content);
        $this->assertStringContainsString('dev_flags_physical', $content);
        $this->assertStringContainsString('interview', $content);
    }

    public function test_import_with_father_and_mother_home_address(): void
    {
        $csvContent = implode("\n", [
            'student_num,first_name,last_name,grade_le,gender,birthday,address,father_name,father_birthday,father_address,mother_name,mother_birthday,mother_address',
            '26-999,Alexander,Reyes,Grade 2,Male,2018-03-15,"Purok 1, Lipa City",Arturo Reyes,1980-01-10,"123 Father St, Lipa City",Alicia Reyes,1982-05-20,"456 Mother Ave, Lipa City"',
        ]);

        $file = UploadedFile::fake()->createWithContent('addresses.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('admin.students.index'));

        $student = Student::where('student_number', '26-999')->first();
        $this->assertNotNull($student);
        $this->assertEquals('123 Father St, Lipa City', $student->father_profile['address']);
        $this->assertEquals('456 Mother Ave, Lipa City', $student->mother_profile['address']);

        // Check edit page reflects these addresses
        $editResponse = $this->actingAs($this->admin)->get(route('admin.students.edit', $student));
        $editResponse->assertOk();
        $editResponse->assertSee('value="123 Father St, Lipa City"', false);
        $editResponse->assertSee('value="456 Mother Ave, Lipa City"', false);

        // Check show page displays these addresses
        $showResponse = $this->actingAs($this->admin)->get(route('admin.students.show', $student));
        $showResponse->assertOk();
        $showResponse->assertSee('123 Father St, Lipa City', false);
        $showResponse->assertSee('456 Mother Ave, Lipa City', false);
    }

    public function test_import_with_extended_sis_attributes(): void
    {
        $csvContent = implode("\n", [
            'student_number,first_name,last_name,grade_level,parental_status,residency_status,home_ownership,previous_school,dev_flags_physical,interview,psa',
            '26-888,Christian,Santos,Grade 4,Married Civilly,With grandparents,Rented,Holy Trinity School,Peanut allergy,yes,yes',
        ]);

        $file = UploadedFile::fake()->createWithContent('extended_attrs.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('admin.students.index'));

        $student = Student::where('student_number', '26-888')->first();
        $this->assertNotNull($student);
        $this->assertEquals('Married Civilly', $student->parental_status);
        $this->assertEquals('With grandparents', $student->residency_status);
        $this->assertEquals('Rented', $student->home_ownership);
        $this->assertEquals('Holy Trinity School', $student->previous_school);
        $this->assertEquals('Peanut allergy', $student->dev_flags_physical);
        $this->assertEquals('yes', $student->document_checklist['interview'] ?? null);
        $this->assertEquals('yes', $student->document_checklist['psa'] ?? null);
    }

    public function test_import_with_full_63_headers_and_verify_all_fields_retained(): void
    {
        $csvContent = implode("\n", [
            'student_number,first_name,middle_name,last_name,grade_level,gender,date_of_birth,age_upon_enrollment,address,siblings_count,lrn,payment_scheme,date_enrolled,remarks,parental_status,father_name,father_mobile,father_email,father_birthday,father_religion,father_nationality,father_education,father_occupation,father_employer,father_address,father_fb,mother_name,mother_mobile,mother_email,mother_birthday,mother_religion,mother_nationality,mother_education,mother_occupation,mother_employer,mother_address,mother_fb,guardian_name,guardian_relationship,guardian_phone,guardian_email,guardian_occupation,guardian_address,guardian_fb,residency_status,home_ownership,previous_school,disciplinary_history,marketing_referral,dev_flags_physical,dev_flags_social,dev_flags_emotional,dev_flags_cognitive,dev_flags_speech,interview,psa,photos,sf9_kinder,eccd,kinder_certificate,sf10_es,sf9_transferee,sf10_transferee',
            '23-991,"Dylan Clavis",B.,Baldivino,"Grade 3",Male,2018-08-07,8,"Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City",1,427030230011,installment,2026-06-15,,"Married in Church","Cliford Bagor Baldivino",09102758371,clifordbaldivino@gmail.com,1985-05-12,"Roman Catholic",Filipino,"College Graduate",Engineer,"Private Firm","Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City","Cliford Baldivino","Mae Baldivino",09106547091,mae.baldivino@gmail.com,1987-10-24,"Roman Catholic",Filipino,"College Graduate",Accountant,"Lipa City Hall","Blk 6 Lot 19 Ph 3 St. Joseph Homes, Inosluban, Lipa City","Mae Baldivino",,,,,,,,"With parents",Owned,"Lipa Montessori",,"Internet / Social Media","Asthma triggers in cold weather",,,,,yes,yes,yes,,,,to_follow,yes,to_follow',
            '24-992,"James Calvin",,Napeas,"Grade 3",Male,2018-04-18,8,"Purok 3, Inosluban, Lipa City",0,,installment,2026-06-18,,Separated,,,,,,,,,,,,,,,,,,,,,,,"Jessica C. Napeas",Aunt,09124979398,jessica.napeas@gmail.com,"Business Owner","Purok 3, Inosluban, Lipa City","Jessica Napeas","With guardians / others",Rented,"Inosluban Elementary School",,"Friends / Neighbors",,,,,,yes,yes,yes,,,,to_follow,yes,to_follow'
        ]);

        $file = UploadedFile::fake()->createWithContent('all_63_columns.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('admin.students.index'));

        // Verify Student 1: Dylan Clavis
        $s1 = Student::where('student_number', '23-991')->first();
        $this->assertNotNull($s1);
        $this->assertEquals('2026-06-15', $s1->date_enrolled ? $s1->date_enrolled->format('Y-m-d') : null);
        $this->assertEquals('Cliford Bagor Baldivino', $s1->father_profile['name'] ?? null);
        $this->assertEquals('Roman Catholic', $s1->father_profile['religion'] ?? null);
        $this->assertEquals('Engineer', $s1->father_profile['occupation'] ?? null);
        $this->assertEquals('Private Firm', $s1->father_profile['employer'] ?? null);
        $this->assertEquals('Cliford Baldivino', $s1->father_profile['fb'] ?? null);
        $this->assertEquals('Accountant', $s1->mother_profile['occupation'] ?? null);
        $this->assertEquals('Lipa City Hall', $s1->mother_profile['employer'] ?? null);
        $this->assertEquals('yes', $s1->document_checklist['sf9_transferee'] ?? null);
        $this->assertEquals('to_follow', $s1->document_checklist['sf10_transferee'] ?? null);

        // Verify show view displays company and FB account
        $show1 = $this->actingAs($this->admin)->get(route('admin.students.show', $s1));
        $show1->assertOk();
        $show1->assertSee('Private Firm', false);
        $show1->assertSee('Cliford Baldivino', false);
        $show1->assertSee('Lipa City Hall', false);
        $show1->assertSee('Document Requirements Checklist:', false);

        // Verify Student 2: James Calvin
        $s2 = Student::where('student_number', '24-992')->first();
        $this->assertNotNull($s2);
        $this->assertEquals('Jessica C. Napeas', $s2->guardian_name);
        $this->assertEquals('Aunt', $s2->guardian_relationship);
        $this->assertEquals('Business Owner', $s2->guardian_profile['occupation'] ?? null);
        $this->assertEquals('Jessica Napeas', $s2->guardian_profile['fb'] ?? null);

        $show2 = $this->actingAs($this->admin)->get(route('admin.students.show', $s2));
        $show2->assertOk();
        $show2->assertSee('Jessica C. Napeas', false);
        $show2->assertSee('Business Owner', false);
    }
}

