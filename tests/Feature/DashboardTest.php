<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Course;
use App\Models\CourseRecord;
use App\Models\Lecturer;
use App\Models\LecturerPerformance;
use App\Models\Period;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_empty_state_and_populated_metrics_and_charts(): void
    {
        $admin = Admin::create([
            'username' => 'admin_dash',
            'password' => Hash::make('Password1!'),
        ]);
        $this->actingAs($admin);

        // Empty database renders cleanly
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('No student data yet')
            ->assertSee('No TLE records yet');

        // Seed representative data
        $batch25 = Batch::create(['batch_name' => 'PPTI 25', 'binus_batch_code' => 'Batch 9A']);
        $batch26 = Batch::create(['batch_name' => 'PPTI 26', 'binus_batch_code' => 'Batch 9B']);

        Student::create([
            'nim' => '2501580001',
            'name' => 'Active Strong',
            'batch_id' => $batch25->id,
            'status' => 'Active',
            'cumulative_gpa' => 3.70,
        ]);
        Student::create([
            'nim' => '2601580002',
            'name' => 'Active Eval',
            'batch_id' => $batch26->id,
            'status' => 'Active',
            'cumulative_gpa' => 2.65,
        ]);
        Student::create([
            'nim' => '2201580003',
            'name' => 'Grad Summa',
            'batch_id' => $batch25->id,
            'status' => 'Graduated',
            'graduation_date' => '2026-08-20',
            'graduation_honors' => 'Summa Cum Laude',
            'cumulative_gpa' => 3.95,
        ]);

        $lecturer = Lecturer::create([
            'lecturer_code' => 'D6001',
            'name' => 'Dr. Dash',
            'status' => 'Active',
        ]);
        $period = Period::create(['period_name' => 'Semester 1 - 2026', 'start_date' => '2026-02-15']);
        $course = Course::create(['course_code' => 'COMP6047', 'course_name' => 'Algorithm and Programming', 'sks' => '4/2']);
        $record = CourseRecord::create([
            'record_code' => 'CR-2026-S1-001',
            'course_id' => $course->id,
            'period_id' => $period->id,
            'batch_id' => $batch26->id,
            'lecturer_id' => $lecturer->id,
        ]);
        LecturerPerformance::create([
            'lecturer_id' => $lecturer->id,
            'course_record_id' => $record->id,
            'ikadq' => 3.88,
        ]);

        AuditLog::create([
            'admin_id' => $admin->id,
            'action_type' => 'CREATE',
            'target_entity' => 'Student',
            'target_id' => 1,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total Students')
            ->assertSee('Academic Evaluation')
            ->assertSee('Total Lecturers')
            ->assertSee('Course Records')
            ->assertSee('Student Status')
            ->assertSee('Graduation Honors &amp; GPA', false)
            ->assertSee('Summa Cum Laude')
            ->assertSee('GPA Distribution')
            ->assertSee('Students per Batch')
            ->assertSee('Average TLE by Period')
            ->assertSee('Semester 1 - 2026')
            ->assertSee('3.88')
            ->assertSee('Recent Activity')
            ->assertSee('CREATE');
    }
}
