<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Batch;
use App\Models\Course;
use App\Models\CourseRecord;
use App\Models\Lecturer;
use App\Models\Period;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BatchBinusCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_batch_supports_ppti_and_binus_codes_with_max_15_chars_and_displays_across_views(): void
    {
        $admin = Admin::create([
            'username' => 'admin_batch_binus',
            'password' => Hash::make('Password1!'),
        ]);
        $this->actingAs($admin);

        // Max 15 char validation on both fields
        $this->post(route('input-data.store', 'batch'), [
            'batch_name' => str_repeat('A', 16),
            'binus_batch_code' => str_repeat('B', 16),
        ])->assertSessionHasErrors(['batch_name', 'binus_batch_code']);

        // Create valid batch with both codes
        $this->post(route('input-data.store', 'batch'), [
            'batch_name' => 'PPTI 20',
            'binus_batch_code' => 'Batch 12A',
        ])->assertRedirect(route('input-data.show', 'batch'));

        $batch = Batch::where('batch_name', 'PPTI 20')->firstOrFail();
        $this->assertSame('Batch 12A', $batch->binus_batch_code);

        // Duplicate binus_batch_code rejected
        $this->post(route('input-data.store', 'batch'), [
            'batch_name' => 'PPTI 21',
            'binus_batch_code' => 'Batch 12A',
        ])->assertSessionHasErrors(['binus_batch_code']);

        // Existing Batches table on Input Data displays both columns
        $this->get(route('input-data.show', 'batch'))
            ->assertOk()
            ->assertSee('PPTI Batch')
            ->assertSee('BINUS Batch')
            ->assertSee('PPTI 20')
            ->assertSee('Batch 12A');

        // Seed linked student, lecturer, and course record
        $student = Student::create([
            'nim' => '2601590001',
            'name' => 'Bima Binus',
            'batch_id' => $batch->id,
            'status' => 'Active',
            'cumulative_gpa' => 3.70,
        ]);
        $lecturer = Lecturer::create([
            'lecturer_code' => 'D8001',
            'name' => 'Dr. Binus Batch',
            'status' => 'Active',
        ]);
        $lecturer->batches()->attach($batch->id);

        $period = Period::create(['period_name' => 'Semester 1 - 2026', 'start_date' => '2026-02-15']);
        $course = Course::create(['course_code' => 'COMP6047', 'course_name' => 'Algorithm and Programming', 'sks' => '4/2']);
        $record = CourseRecord::create([
            'record_code' => 'CR-2026-S1-200',
            'course_id' => $course->id,
            'period_id' => $period->id,
            'batch_id' => $batch->id,
            'lecturer_id' => $lecturer->id,
        ]);

        // Student List + Search by BINUS Batch + Student Profile
        $this->get(route('students.index', ['q' => 'Batch 12A']))
            ->assertOk()
            ->assertSee('PPTI Batch')
            ->assertSee('BINUS Batch')
            ->assertSee('Batch 12A')
            ->assertSee('Bima Binus');

        $this->get(route('students.profile', $student->id))
            ->assertOk()
            ->assertSee('PPTI Batch')
            ->assertSee('BINUS Batch')
            ->assertSee('Batch 12A');

        // Lecturer List + Search by BINUS Batch
        $this->get(route('lecturers.index', ['q' => 'Batch 12A']))
            ->assertOk()
            ->assertSee('PPTI Batch')
            ->assertSee('BINUS Batch')
            ->assertSee('Batch 12A')
            ->assertSee('Dr. Binus Batch');

        // Course Records List + Search by BINUS Batch + Detail Page
        $this->get(route('course-records.index', ['q' => 'Batch 12A']))
            ->assertOk()
            ->assertSee('PPTI Batch')
            ->assertSee('BINUS Batch')
            ->assertSee('Batch 12A')
            ->assertSee('CR-2026-S1-200');

        $this->get(route('course-records.show', $record->id))
            ->assertOk()
            ->assertSee('PPTI Batch')
            ->assertSee('BINUS Batch')
            ->assertSee('Batch 12A');
    }
}
