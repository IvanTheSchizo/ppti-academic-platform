<?php

namespace Tests\Feature;

use App\Http\Controllers\InputDataController;
use App\Models\Admin;
use App\Models\Batch;
use App\Models\Course;
use App\Models\CourseRecord;
use App\Models\Lecturer;
use App\Models\LecturerPerformance;
use App\Models\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseOneRevisionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_tle_labels_exports_template_and_csv_import_aliases(): void
    {
        $admin = Admin::create([
            'username' => 'admin_phase1',
            'password' => Hash::make('Password1!'),
        ]);
        $this->actingAs($admin);

        $batch = Batch::create(['batch_name' => 'PPTI 26']);
        $period = Period::create(['period_name' => 'Semester 1 - 2026', 'start_date' => '2026-02-15']);
        $course = Course::create(['course_code' => 'COMP6047', 'course_name' => 'Algorithm and Programming', 'sks' => '4/2']);
        $lecturer = Lecturer::create(['lecturer_code' => 'D6001', 'name' => 'Dr. TLE', 'status' => 'Active']);

        $record = CourseRecord::create([
            'record_code' => 'CR-2026-S1-001',
            'course_id' => $course->id,
            'period_id' => $period->id,
            'batch_id' => $batch->id,
            'lecturer_id' => $lecturer->id,
        ]);
        LecturerPerformance::create([
            'lecturer_id' => $lecturer->id,
            'course_record_id' => $record->id,
            'ikadq' => 3.85,
        ]);

        // UI pages display TLE instead of IKADQ
        $this->get(route('course-records.show', $record->id))
            ->assertOk()
            ->assertSee('TLE')
            ->assertDontSee('IKADQ');

        $this->get(route('lecturers.profile', [$lecturer->id, 'tab' => 'courses']))
            ->assertOk()
            ->assertSee('TLE')
            ->assertDontSee('IKADQ');

        // Input Data shows required field legend and TLE label on course-record tab
        $this->get(route('input-data.show', 'course-record'))
            ->assertOk()
            ->assertSee('Required field')
            ->assertSee('TLE')
            ->assertDontSee('IKADQ');

        // Template CSV uses tle header and includes 1 example row
        $template = $this->get(route('input-data.import.template', 'course-record'));
        $template->assertOk();
        $templateLines = preg_split('/\r?\n/', trim($template->getContent()));
        $this->assertCount(2, $templateLines);
        $this->assertSame('course_code,period,batch,lecturer_code,tle,students', $templateLines[0]);
        $this->assertStringContainsString('COMP6047', $templateLines[1]);

        // Every import tab template has matching header and example row column counts
        foreach (InputDataController::IMPORT_TABS as $importTab) {
            $resp = $this->get(route('input-data.import.template', $importTab));
            $resp->assertOk();
            $lines = preg_split('/\r?\n/', trim($resp->getContent()));
            $this->assertCount(2, $lines, "Expected header + example row for {$importTab}");
            $this->assertSame(
                count(str_getcsv($lines[0], ',', '"', '')),
                count(str_getcsv($lines[1], ',', '"', '')),
                "Column count mismatch in {$importTab} template"
            );
        }

        // Exports use TLE header
        $recordCsv = $this->get(route('course-records.show.export', $record->id))->streamedContent();
        $this->assertStringContainsString('"Record Code","Course Code","Course Name",Period,Batch,Lecturer,TLE', $recordCsv);

        $lecturerCsv = $this->get(route('lecturers.profile.export', [$lecturer->id, 'tab' => 'courses']))->streamedContent();
        $this->assertStringContainsString('Period,"Course ID","Course Name",Batch,TLE,Students', $lecturerCsv);

        // CSV import accepts the new `tle` header
        $csv = implode("\n", [
            'course_code,period,batch,lecturer_code,tle,students',
            'COMP6047,Semester 2 - 2026,PPTI 26,D6001,3.92,',
        ]);
        $file = UploadedFile::fake()->createWithContent('cr.csv', $csv);
        $preview = $this->postJson(route('input-data.import.preview', 'course-record'), ['file' => $file]);
        $preview->assertOk()->assertJsonPath('valid', 1)->assertJsonPath('invalid', 0);

        $this->postJson(route('input-data.import.commit', 'course-record'), ['token' => $preview->json('token')])
            ->assertOk()
            ->assertJsonPath('imported', 1);

        $this->assertDatabaseHas('lecturer_performances', ['lecturer_id' => $lecturer->id, 'ikadq' => 3.92]);
    }

    public function test_lecturers_can_be_filtered_by_course_records_code_and_name(): void
    {
        $admin = Admin::create([
            'username' => 'admin_lec_course_filter',
            'password' => Hash::make('Password1!'),
        ]);
        $this->actingAs($admin);

        $batch = Batch::create(['batch_name' => 'PPTI 26']);
        $period = Period::create(['period_name' => 'Semester 1 - 2026', 'start_date' => '2026-02-15']);
        $algo = Course::create(['course_code' => 'COMP6047', 'course_name' => 'Algorithm and Programming', 'sks' => '4/2']);
        $db = Course::create(['course_code' => 'ISYS6169', 'course_name' => 'Database Systems', 'sks' => '4/2']);

        $lecAlgo = Lecturer::create(['lecturer_code' => 'D7001', 'name' => 'Dr. Algo Only', 'status' => 'Active']);
        $lecDb = Lecturer::create(['lecturer_code' => 'D7002', 'name' => 'Dr. DB Only', 'status' => 'Active']);
        $lecNone = Lecturer::create(['lecturer_code' => 'D7003', 'name' => 'Dr. No Course', 'status' => 'Active']);

        CourseRecord::create([
            'record_code' => 'CR-2026-S1-101',
            'course_id' => $algo->id,
            'period_id' => $period->id,
            'batch_id' => $batch->id,
            'lecturer_id' => $lecAlgo->id,
        ]);
        CourseRecord::create([
            'record_code' => 'CR-2026-S1-102',
            'course_id' => $db->id,
            'period_id' => $period->id,
            'batch_id' => $batch->id,
            'lecturer_id' => $lecDb->id,
        ]);

        // Filter by single course
        $single = $this->get(route('lecturers.index', ['course' => ['COMP6047']]));
        $single->assertOk()
            ->assertSee('COMP6047 - Algorithm and Programming')
            ->assertSee('Dr. Algo Only')
            ->assertDontSee('Dr. DB Only')
            ->assertDontSee('Dr. No Course');

        // Filter by multiple courses
        $multi = $this->get(route('lecturers.index', ['course' => ['COMP6047', 'ISYS6169']]));
        $multi->assertOk()
            ->assertSee('Dr. Algo Only')
            ->assertSee('Dr. DB Only')
            ->assertDontSee('Dr. No Course');

        // Export respects course filter too
        $csv = $this->get(route('lecturers.export', ['course' => ['ISYS6169']]))->streamedContent();
        $this->assertStringContainsString('Dr. DB Only', $csv);
        $this->assertStringNotContainsString('Dr. Algo Only', $csv);
    }
}
