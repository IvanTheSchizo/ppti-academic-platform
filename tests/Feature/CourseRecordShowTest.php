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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CourseRecordShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_record_show_displays_grades_supports_search_and_has_single_remove_form(): void
    {
        $admin = Admin::create([
            'username' => 'admin_cr_show',
            'password' => Hash::make('Password1!'),
        ]);
        $this->actingAs($admin);

        $batch = Batch::create(['batch_name' => 'PPTI 20']);
        $period = Period::create(['period_name' => '2026 - Odd', 'start_date' => '2026-09-01']);
        $course = Course::create(['course_code' => 'COMP9001', 'course_name' => 'Systems Design', 'sks' => '4']);
        $lecturer = Lecturer::create(['lecturer_code' => 'D9901', 'name' => 'Dr. Show', 'status' => 'Active']);

        $record = CourseRecord::create([
            'record_code' => 'CR-2026-S1-001',
            'course_id' => $course->id,
            'period_id' => $period->id,
            'batch_id' => $batch->id,
            'lecturer_id' => $lecturer->id,
        ]);

        $alice = Student::create([
            'nim' => '2990000001',
            'name' => 'Alice Graded',
            'batch_id' => $batch->id,
            'status' => 'Active',
            'cumulative_gpa' => 3.90,
        ]);
        $bob = Student::create([
            'nim' => '2990000002',
            'name' => 'Bob Ungraded',
            'batch_id' => $batch->id,
            'status' => 'Active',
            'cumulative_gpa' => 3.50,
        ]);

        StudentGrade::create([
            'student_id' => $alice->id,
            'course_record_id' => $record->id,
            'letter_grade' => 'A-',
            'numeric_grade' => 3.67,
        ]);
        StudentGrade::create([
            'student_id' => $bob->id,
            'course_record_id' => $record->id,
            'letter_grade' => null,
            'numeric_grade' => null,
        ]);

        $response = $this->get(route('course-records.show', $record->id));
        $response->assertOk();
        $response->assertSee('Alice Graded');
        $response->assertSee('Bob Ungraded');
        $response->assertSee('<td>A-</td>', false);
        $response->assertSee('<td>-</td>', false);
        $response->assertSee('name="q"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'id="remove-student-form"'));
        $response->assertDontSee('id="remove-student-confirm"', false);

        // Search enrolled students on the table (assert on table row hrefs so modal lists don't confuse check)
        $filtered = $this->get(route('course-records.show', [$record->id, 'q' => 'Alice']));
        $filtered->assertOk();
        $this->assertSame(1, substr_count($filtered->getContent(), route('students.profile', $alice->id)));
        $this->assertSame(0, substr_count($filtered->getContent(), route('students.profile', $bob->id)));

        // Export CSV includes Grade breakdown columns and student grade values
        $csv = $this->get(route('course-records.show.export', $record->id))->streamedContent();
        $this->assertStringContainsString('NIM,Name,Batch,Assignment,Project,"Mid Exam","Final Exam",Grade', $csv);
        $this->assertStringContainsString('2990000001,"Alice Graded","PPTI 20",-,-,-,-,A-', $csv);
        $this->assertStringContainsString('2990000002,"Bob Ungraded","PPTI 20",-,-,-,-,-', $csv);
    }

    public function test_lecturer_profile_courses_tab_links_rows_to_course_records(): void
    {
        $admin = Admin::create([
            'username' => 'admin_lec_courses',
            'password' => Hash::make('Password1!'),
        ]);
        $this->actingAs($admin);

        $batch = Batch::create(['batch_name' => 'PPTI 21']);
        $period = Period::create(['period_name' => '2026 - Odd', 'start_date' => '2026-09-01']);
        $course = Course::create(['course_code' => 'COMP9002', 'course_name' => 'Algorithms', 'sks' => '4']);
        $lecturer = Lecturer::create(['lecturer_code' => 'D9902', 'name' => 'Dr. Algo', 'status' => 'Active']);

        $record = CourseRecord::create([
            'record_code' => 'CR-2026-S1-002',
            'course_id' => $course->id,
            'period_id' => $period->id,
            'batch_id' => $batch->id,
            'lecturer_id' => $lecturer->id,
        ]);

        $response = $this->get(route('lecturers.profile', [$lecturer->id, 'tab' => 'courses']));
        $response->assertOk();
        $response->assertSee('data-row-href="'.route('course-records.show', $record->id).'"', false);
        $response->assertSee('Algorithms');
    }
}
