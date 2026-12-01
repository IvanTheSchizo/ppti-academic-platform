<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Batch;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentGraduationDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_input_data_form_and_student_profile_support_graduation_date(): void
    {
        $admin = Admin::create([
            'username' => 'admin_grad_crud',
            'password' => Hash::make('Password1!'),
        ]);
        $this->actingAs($admin);

        $batch = Batch::create(['batch_name' => 'PPTI20']);

        $this->post(route('input-data.store', 'student'), [
            'nim' => '2930000001',
            'name' => 'Student Graduated',
            'batch_id' => $batch->id,
            'status' => 'Graduated',
            'graduation_date' => '2026-07-15',
            'graduation_honors' => 'Cum Laude',
        ])->assertRedirect();

        $student = Student::where('nim', '2930000001')->firstOrFail();
        $this->assertSame('Graduated', $student->status);
        $this->assertSame('2026-07-15', $student->graduation_date?->toDateString());
        $this->assertSame('Cum Laude', $student->graduation_honors);

        $profileResponse = $this->get(route('students.profile', $student->id));
        $profileResponse->assertOk();
        $profileResponse->assertSee('Graduation Date');
        $profileResponse->assertSee('15 July 2026');
        $profileResponse->assertSee('Honors');
        $profileResponse->assertSee('Cum Laude');

        // Update graduation date and honors
        $this->put(route('students.update', $student->id), [
            'nim' => '2930000001',
            'name' => 'Student Graduated',
            'batch_id' => $batch->id,
            'status' => 'Graduated',
            'graduation_date' => '2026-08-20',
            'graduation_honors' => 'Summa Cum Laude',
        ])->assertRedirect();

        $student->refresh();
        $this->assertSame('2026-08-20', $student->graduation_date?->toDateString());
        $this->assertSame('Summa Cum Laude', $student->graduation_honors);

        $exportList = $this->get(route('students.export'))->streamedContent();
        $this->assertStringContainsString('Graduation Date', $exportList);
        $this->assertStringContainsString('Honors', $exportList);
        $this->assertStringContainsString('2026-08-20', $exportList);
        $this->assertStringContainsString('Summa Cum Laude', $exportList);

        $exportProfile = $this->get(route('students.profile.export', $student->id))->streamedContent();
        $this->assertStringContainsString('Graduation Date', $exportProfile);
        $this->assertStringContainsString('Honors', $exportProfile);
        $this->assertStringContainsString('2026-08-20', $exportProfile);
        $this->assertStringContainsString('Summa Cum Laude', $exportProfile);

        // Switching away from Graduated clears graduation_date and graduation_honors
        $this->put(route('students.update', $student->id), [
            'nim' => '2930000001',
            'name' => 'Student Graduated',
            'batch_id' => $batch->id,
            'status' => 'Active',
            'graduation_date' => '2026-08-20',
            'graduation_honors' => 'Summa Cum Laude',
        ])->assertRedirect();

        $student->refresh();
        $this->assertSame('Active', $student->status);
        $this->assertNull($student->graduation_date);
        $this->assertNull($student->graduation_honors);
    }

    public function test_student_csv_import_supports_graduation_date(): void
    {
        $admin = Admin::create([
            'username' => 'admin_grad_csv',
            'password' => Hash::make('Password1!'),
        ]);
        $this->actingAs($admin);

        $csv = implode("\n", [
            'nim,name,batch,status,graduation_date,graduation_honors',
            '2940000001,CSV Graduated,PPTI20,Graduated,2026-07-15,Magna Cum Laude',
            '2940000002,CSV Active,PPTI20,Active,2026-07-15,Cum Laude',
        ]);

        $file = UploadedFile::fake()->createWithContent('students_grad.csv', $csv);
        $preview = $this->postJson(route('input-data.import.preview', 'student'), ['file' => $file]);
        $preview->assertOk()->assertJsonPath('valid', 2)->assertJsonPath('invalid', 0);

        $this->postJson(route('input-data.import.commit', 'student'), ['token' => $preview->json('token')])
            ->assertOk()
            ->assertJsonPath('imported', 2);

        $graduated = Student::where('nim', '2940000001')->firstOrFail();
        $active = Student::where('nim', '2940000002')->firstOrFail();
        $this->assertSame('2026-07-15', $graduated->graduation_date?->toDateString());
        $this->assertSame('Magna Cum Laude', $graduated->graduation_honors);
        $this->assertNull($active->graduation_date);
        $this->assertNull($active->graduation_honors);

        // Re-import: blank graduation_date/honors retain existing values while Graduated
        $reimportCsv = implode("\n", [
            'nim,name,batch,status,graduation_date,graduation_honors',
            '2940000001,CSV Graduated,PPTI20,Graduated,,',
        ]);

        $reimportFile = UploadedFile::fake()->createWithContent('students_grad_reimport.csv', $reimportCsv);
        $reimportPreview = $this->postJson(route('input-data.import.preview', 'student'), ['file' => $reimportFile]);
        $reimportPreview->assertOk()->assertJsonPath('valid', 1)->assertJsonPath('invalid', 0);

        $this->postJson(route('input-data.import.commit', 'student'), ['token' => $reimportPreview->json('token')])
            ->assertOk()
            ->assertJsonPath('imported', 1);

        $graduated->refresh();
        $this->assertSame('2026-07-15', $graduated->graduation_date?->toDateString());
        $this->assertSame('Magna Cum Laude', $graduated->graduation_honors);
    }
}
