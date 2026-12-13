<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Batch;
use App\Models\Course;
use App\Models\CourseRecord;
use App\Models\Lecturer;
use App\Models\LecturerPerformance;
use App\Models\Period;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Models\StudentSemesterGpa;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_seeder_populates_full_realistic_dataset_and_preserves_admins(): void
    {
        $admin = Admin::create([
            'username' => 'cloud_admin',
            'password' => Hash::make('Password1!'),
        ]);

        $this->seed(DemoDataSeeder::class);

        // Preserves existing admins
        $this->assertDatabaseHas('admins', ['id' => $admin->id, 'username' => 'cloud_admin']);

        // Core counts
        $this->assertSame(26, Batch::count());
        $this->assertSame(12, Period::count());
        $this->assertSame(15, Course::count());
        $this->assertSame(50, Lecturer::count());
        $this->assertSame(500, Student::count());
        $this->assertGreaterThan(80, CourseRecord::count());
        $this->assertSame(CourseRecord::count(), LecturerPerformance::count());
        $this->assertGreaterThan(1000, StudentGrade::count());
        $this->assertGreaterThan(1000, StudentSemesterGpa::count());

        // Batch range PPTI 1..PPTI 26
        $this->assertDatabaseHas('batches', ['batch_name' => 'PPTI 1']);
        $this->assertDatabaseHas('batches', ['batch_name' => 'PPTI 26']);

        // Student attribute completeness & status-specific fields
        $this->assertSame(0, Student::whereNull('batch_id')->count());
        $this->assertSame(0, Student::whereNull('email')->count());
        $this->assertSame(0, Student::whereNull('phone_number')->count());
        $this->assertSame(0, Student::whereNull('date_of_birth')->count());
        $this->assertSame(0, Student::whereNull('gender')->count());

        foreach (Student::STATUSES as $status) {
            $this->assertGreaterThan(0, Student::where('status', $status)->count(), "Missing student status: {$status}");
        }
        $this->assertSame(0, Student::where('status', 'Graduated')->whereNull('graduation_date')->count());
        foreach (Student::GRADUATION_HONORS as $honor) {
            $this->assertGreaterThan(0, Student::where('graduation_honors', $honor)->count(), "Missing honor: {$honor}");
        }
        $this->assertSame(0, Student::whereIn('status', Student::REASON_STATUSES)->whereNull('status_reason')->count());

        // Lecturer attribute completeness & status-specific fields
        $this->assertGreaterThan(0, Lecturer::where('status', 'Active')->count());
        $this->assertGreaterThan(0, Lecturer::where('status', 'Inactive')->count());
        $this->assertSame(0, Lecturer::where('status', 'Inactive')->whereNull('status_reason')->count());
        $this->assertSame(0, Lecturer::whereNull('job_start_date')->count());
        $this->assertSame(0, Lecturer::doesntHave('batches')->count());

        // Main pages render cleanly with the seeded dataset
        $this->actingAs($admin);
        $this->get(route('students.index'))->assertOk();
        $this->get(route('lecturers.index'))->assertOk();
        $this->get(route('course-records.index'))->assertOk();
    }
}
