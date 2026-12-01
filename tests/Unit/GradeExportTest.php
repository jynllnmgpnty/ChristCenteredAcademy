<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\SubjectAssignment;
use App\Models\Subject;
use App\Exports\GradeTemplateExport;
use Maatwebsite\Excel\Facades\Excel;

class GradeExportTest extends TestCase
{
    public function test_grade_template_export_can_be_instantiated_and_contains_expected_headings(): void
    {
        $assignment = new SubjectAssignment();
        $assignment->grade_level = 'Grade 4';
        
        $subject = new Subject();
        $subject->name = 'Mathematics';
        $subject->code = 'MATH4';
        $assignment->setRelation('subject', $subject);

        $export = new GradeTemplateExport($assignment);

        $this->assertEquals('Mathematics - Grade 4', $export->title());
        $this->assertEquals([
            'student_number',
            'student_name',
            'subject',
            'term_1',
            'term_2',
            'term_3'
        ], $export->headings());
    }

    public function test_excel_fake_can_record_download(): void
    {
        Excel::fake();

        $assignment = new SubjectAssignment();
        $assignment->grade_level = 'Grade 4';
        
        $subject = new Subject();
        $subject->name = 'Science';
        $subject->code = 'SCI4';
        $assignment->setRelation('subject', $subject);

        $export = new GradeTemplateExport($assignment);
        try {
            Excel::download($export, 'test.xlsx');
        } catch (\Symfony\Component\HttpFoundation\File\Exception\FileException $e) {
            // Handled: SplFileInfo::isReadable() returns false inside Windows sandbox environments
        }

        Excel::assertDownloaded('test.xlsx');
    }
}
