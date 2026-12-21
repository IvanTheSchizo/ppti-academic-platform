<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Batch;
use App\Models\Course;
use App\Models\CourseRecord;
use App\Models\Lecturer;
use App\Models\Period;
use App\Models\Student;
use App\Models\StudentGrade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GradeTranscriptBreakdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_grade_transcript_scores_can_be_saved_via_form_and_csv_and_displayed_and_exported(): void
    {
        $admin = Admin::create([
            'username' => 'admin_transcript',
            'password' => Hash::make('Password1!'),
        ]);
        $this->actingAs($admin);

        $batch = Batch::create(['batch_name' => 'PPTI 26', 'binus_batch_code' => 'Batch 9B']);
        $period = Period::create(['period_name' => 'Semester 1 - 2026', 'start_date' => '2026-02-15']);
        $course = Course::create(['course_code' => 'COMP6047', 'course_name' => 'Algorithm and Programming', 'sks' => '4/2']);
        $lecturer = Lecturer::create(['lecturer_code' => 'D6001', 'name' => 'Dr. Transcript', 'status' => 'Active']);

        $record = CourseRecord::create([
            'record_code' => 'CR-2026-S1-301',
            'course_id' => $course->id,
            'period_id' => $period->id,
            'batch_id' => $batch->id,
            'lecturer_id' => $lecturer->id,
        ]);

        $student = Student::create([
            'nim' => '2601595001',
            'name' => 'Citra Transcript',
            'batch_id' => $batch->id,
            'status' => 'Active',
            'cumulative_gpa' => 3.90,
        ]);

        // 1. Save via Input Data -> Grades manual form
        $this->post(route('input-data.store', 'grades'), [
            'course_record_id' => $record->id,
            'grades' => [$student->id => 'A'],
            'assignment_scores' => [$student->id => '90.50'],
            'project_scores' => [$student->id => '95.00'],
            'mid_exam_scores' => [$student->id => '88.25'],
            'final_exam_scores' => [$student->id => '92.00'],
        ])->assertRedirect(route('input-data.show', 'grades'));

        $grade = StudentGrade::where('student_id', $student->id)->where('course_record_id', $record->id)->firstOrFail();
        $this->assertSame('90.50', (string) $grade->assignment_score);
        $this->assertSame('95.00', (string) $grade->project_score);
        $this->assertSame('88.25', (string) $grade->mid_exam_score);
        $this->assertSame('92.00', (string) $grade->final_exam_score);
        $this->assertSame('A', $grade->letter_grade);

        // 2. Student Profile -> Grades tab displays all 4 breakdown columns
        $this->get(route('students.profile', [$student->id, 'tab' => 'grades']))
            ->assertOk()
            ->assertSee('Assignment')
            ->assertSee('Project')
            ->assertSee('Mid Exam')
            ->assertSee('Final Exam')
            ->assertSee('90.50')
            ->assertSee('95.00')
            ->assertSee('88.25')
            ->assertSee('92.00');

        // 3. Course Record Show displays all 4 breakdown columns
        $this->get(route('course-records.show', $record->id))
            ->assertOk()
            ->assertSee('Assignment')
            ->assertSee('Project')
            ->assertSee('Mid Exam')
            ->assertSee('Final Exam')
            ->assertSee('90.50')
            ->assertSee('95.00');

        // 4. Exports include all 4 breakdown columns
        $studentCsv = $this->get(route('students.profile.export', [$student->id, 'tab' => 'grades']))->streamedContent();
        $this->assertStringContainsString('Assignment,Project,"Mid Exam","Final Exam",Grade', $studentCsv);
        $this->assertStringContainsString('90.50,95.00,88.25,92.00,A', $studentCsv);

        $recordCsv = $this->get(route('course-records.show.export', $record->id))->streamedContent();
        $this->assertStringContainsString('NIM,Name,Batch,Assignment,Project,"Mid Exam","Final Exam",Grade', $recordCsv);
        $this->assertStringContainsString('90.50,95.00,88.25,92.00,A', $recordCsv);

        // 5. CSV import supports all 4 breakdown columns and retains blank scores on update
        $csv = implode("\n", [
            'record_code,nim,assignment_score,project_score,mid_exam_score,final_exam_score,grade',
            'CR-2026-S1-301,2601595001,94.00,,,,A',
        ]);
        $file = UploadedFile::fake()->createWithContent('grades.csv', $csv);
        $preview = $this->postJson(route('input-data.import.preview', 'grades'), ['file' => $file]);
        $preview->assertOk()->assertJsonPath('valid', 1)->assertJsonPath('invalid', 0);

        $this->postJson(route('input-data.import.commit', 'grades'), ['token' => $preview->json('token')])
            ->assertOk()
            ->assertJsonPath('imported', 1);

        $grade->refresh();
        $this->assertSame('94.00', (string) $grade->assignment_score);
        $this->assertSame('95.00', (string) $grade->project_score); // retained
    }
}
