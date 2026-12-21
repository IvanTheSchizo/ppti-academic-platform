<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Course;
use App\Models\CourseRecord;
use App\Models\Lecturer;
use App\Models\Period;
use App\Models\Student;
use App\Models\StudentGrade;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoDataSeeder extends Seeder
{
    /**
     * Realistic Indonesian male first names.
     *
     * @var list<string>
     */
    private const MALE_FIRST_NAMES = [
        'Aditya', 'Agung', 'Ahmad', 'Alvin', 'Andi', 'Andre', 'Anton', 'Arif', 'Arya', 'Bagas',
        'Bagus', 'Bayu', 'Bima', 'Bintang', 'Budi', 'Cahyo', 'Christian', 'Daniel', 'Darmawan', 'David',
        'Deni', 'Dimas', 'Dwi', 'Eko', 'Fajar', 'Farhan', 'Felix', 'Ferry', 'Galih', 'Gilang',
        'Hadi', 'Hendra', 'Ilham', 'Imam', 'Indra', 'Irwan', 'Ivan', 'Jason', 'Jonathan', 'Kevin',
        'Lukman', 'Michael', 'Muhammad', 'Naufal', 'Nicholas', 'Nugroho', 'Pandu', 'Prasetyo', 'Putra', 'Rafi',
        'Rahmat', 'Rama', 'Rendy', 'Reza', 'Ricky', 'Ridwan', 'Riko', 'Rizky', 'Ryan', 'Satria',
        'Steven', 'Surya', 'Taufik', 'Teguh', 'Vincent', 'Wahyu', 'William', 'Wisnu', 'Yoga', 'Yusuf',
    ];

    /**
     * Realistic Indonesian female first names.
     *
     * @var list<string>
     */
    private const FEMALE_FIRST_NAMES = [
        'Adinda', 'Agnes', 'Aisyah', 'Amanda', 'Amelia', 'Ananda', 'Anggi', 'Anisa', 'Aulia', 'Ayu',
        'Bella', 'Bunga', 'Celine', 'Chintya', 'Cindy', 'Citra', 'Clara', 'Clarissa', 'Della', 'Desi',
        'Devi', 'Dewi', 'Diah', 'Dina', 'Dinda', 'Eka', 'Elena', 'Elisa', 'Erika', 'Fanny',
        'Farah', 'Febri', 'Felicia', 'Fitri', 'Gita', 'Grace', 'Hana', 'Indah', 'Intan', 'Jessica',
        'Karina', 'Kartika', 'Keisha', 'Laras', 'Lestari', 'Lia', 'Lina', 'Maria', 'Maya', 'Mega',
        'Melisa', 'Michelle', 'Nadia', 'Nabila', 'Natasha', 'Nia', 'Nita', 'Novita', 'Olivia', 'Putri',
        'Rahma', 'Ratna', 'Rina', 'Riska', 'Salsabila', 'Sari', 'Shinta', 'Siti', 'Stephanie', 'Tiara',
    ];

    /**
     * Realistic Indonesian surnames / last names.
     *
     * @var list<string>
     */
    private const LAST_NAMES = [
        'Adiputra', 'Anggraeni', 'Budiman', 'Cahyadi', 'Chandra', 'Darmawan', 'Firmansyah', 'Gunawan',
        'Halim', 'Handayani', 'Hardianto', 'Hartono', 'Haryanto', 'Hermawan', 'Hidayat', 'Irawan',
        'Iskandar', 'Kurniawan', 'Kusuma', 'Lestari', 'Lim', 'Maharani', 'Mahendra', 'Nugraha',
        'Nugroho', 'Oktaviani', 'Pangestu', 'Permana', 'Permatasari', 'Prabowo', 'Prakoso', 'Prasetyo',
        'Pratama', 'Purnama', 'Puspita', 'Putra', 'Putri', 'Raharjo', 'Rahmawati', 'Ramadhan',
        'Salim', 'Sanjaya', 'Santoso', 'Saputra', 'Sari', 'Savitri', 'Setiawan', 'Siregar',
        'Subekti', 'Sudirman', 'Suharto', 'Suryadi', 'Susanto', 'Sutanto', 'Tan', 'Tanjung',
        'Utami', 'Utomo', 'Wibowo', 'Wicaksono', 'Widjaja', 'Wijaya', 'Winata', 'Wulandari', 'Yulianto',
    ];

    /**
     * 15 core PPTI (BCA x BINUS Computer Science) courses.
     *
     * @var list<array{course_code: string, course_name: string, sks: string}>
     */
    private const COURSES = [
        ['course_code' => 'COMP6047', 'course_name' => 'Algorithm and Programming', 'sks' => '4/2'],
        ['course_code' => 'COMP6048', 'course_name' => 'Data Structures', 'sks' => '4/2'],
        ['course_code' => 'COMP6049', 'course_name' => 'Algorithm Design and Analysis', 'sks' => '4'],
        ['course_code' => 'COMP6115', 'course_name' => 'Object Oriented Analysis and Design', 'sks' => '2/2'],
        ['course_code' => 'COMP6140', 'course_name' => 'Data Mining', 'sks' => '2/2'],
        ['course_code' => 'COMP6153', 'course_name' => 'Operating System', 'sks' => '2'],
        ['course_code' => 'COMP6175', 'course_name' => 'Object Oriented Programming', 'sks' => '2/2'],
        ['course_code' => 'COMP6363', 'course_name' => 'Research Methodology in Computer Science', 'sks' => '2'],
        ['course_code' => 'COMP6577', 'course_name' => 'Artificial Intelligence', 'sks' => '4'],
        ['course_code' => 'COMP6598', 'course_name' => 'Introduction to Software Engineering', 'sks' => '2/2'],
        ['course_code' => 'COMP6681', 'course_name' => 'Web Programming', 'sks' => '2/1'],
        ['course_code' => 'COMP6703', 'course_name' => 'Human and Computer Interaction', 'sks' => '2/1'],
        ['course_code' => 'COMP6798', 'course_name' => 'Program Design Methods', 'sks' => '2'],
        ['course_code' => 'ISYS6169', 'course_name' => 'Database Systems', 'sks' => '4/2'],
        ['course_code' => 'CPEN6247', 'course_name' => 'Computer Networks', 'sks' => '2/2'],
    ];

    public function run(): void
    {
        mt_srand(20261214);
        $now = now();

        $this->truncateAcademicTables();

        // 1. Batches: PPTI 1 through PPTI 26 (with corresponding BINUS Batch codes)
        $batchRows = [];
        $binusSuffixes = ['A', 'B', 'C'];
        for ($i = 1; $i <= 26; $i++) {
            $binusGroup = (int) ceil($i / 3);
            $binusSuffix = $binusSuffixes[($i - 1) % 3];
            $batchRows[] = [
                'batch_name' => "PPTI {$i}",
                'binus_batch_code' => "Batch {$binusGroup}{$binusSuffix}",
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('batches')->insert($batchRows);

        /** @var array<int, int> $batchIdByNumber 1..26 => batch.id */
        $batchIdByNumber = [];
        foreach (Batch::all() as $batch) {
            $num = (int) preg_replace('/\D/', '', $batch->batch_name);
            $batchIdByNumber[$num] = $batch->id;
        }

        // 2. Periods: Semester 1 - 2021 through Semester 2 - 2026 (12 periods)
        $periodRows = [];
        for ($year = 2021; $year <= 2026; $year++) {
            $periodRows[] = [
                'period_name' => "Semester 1 - {$year}",
                'start_date' => "{$year}-02-15",
                'end_date' => "{$year}-07-15",
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $periodRows[] = [
                'period_name' => "Semester 2 - {$year}",
                'start_date' => "{$year}-09-01",
                'end_date' => ($year + 1).'-01-31',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('periods')->insert($periodRows);
        $periods = Period::orderBy('start_date')->get()->values();

        // 3. Courses: 15 PPTI courses
        $courseRows = array_map(fn (array $c) => [
            'course_code' => $c['course_code'],
            'course_name' => $c['course_name'],
            'sks' => $c['sks'],
            'created_at' => $now,
            'updated_at' => $now,
        ], self::COURSES);
        DB::table('courses')->insert($courseRows);
        $courses = Course::all()->values();

        // 4. Lecturers: 50 lecturers with full attributes & multi-batch pivot
        $jjaPool = ['Asisten Ahli', 'Asisten Ahli', 'Lektor', 'Lektor', 'Lektor', 'Lektor Kepala', 'Lektor Kepala', 'Guru Besar'];
        $inactiveReasons = [
            'Pensiun',
            'Cuti Studi S3 Luar Negeri',
            'Mutasi ke Fakultas Lain',
            'Kontrak Pengajaran Selesai',
            'Penugasan Struktural Internal',
        ];

        $lecturerRows = [];
        for ($i = 1; $i <= 50; $i++) {
            $gender = ($i % 2 === 0) ? 'Female' : 'Male';
            $firstName = $this->pick($gender === 'Male' ? self::MALE_FIRST_NAMES : self::FEMALE_FIRST_NAMES);
            $lastName = $this->pick(self::LAST_NAMES);

            $jja = $jjaPool[($i - 1) % count($jjaPool)];
            $education = in_array($jja, ['Lektor Kepala', 'Guru Besar'], true) || ($i % 3 === 0) ? 'S3' : 'S2';

            if ($jja === 'Guru Besar') {
                $fullName = "Prof. Dr. {$firstName} {$lastName}, M.Kom.";
            } elseif ($education === 'S3') {
                $fullName = "Dr. {$firstName} {$lastName}, ".($i % 2 === 0 ? 'M.Kom.' : 'M.T.');
            } else {
                $suffix = ($i % 3 === 0) ? 'M.Sc.' : (($i % 2 === 0) ? 'M.Kom.' : 'M.T.');
                $fullName = "{$firstName} {$lastName}, {$suffix}";
            }

            $slug = strtolower(preg_replace('/[^a-z]/i', '', $firstName)).'.'.strtolower(preg_replace('/[^a-z]/i', '', $lastName)).$i;
            $isInactive = $i > 42; // 42 Active, 8 Inactive
            $startYear = mt_rand(2012, 2025);
            $startMonth = mt_rand(1, 12);
            $startDay = mt_rand(1, 28);

            $lecturerRows[] = [
                'nip' => sprintf('19%02d%02d%02d20%02d%04d', mt_rand(70, 94), mt_rand(1, 12), mt_rand(1, 28), $startYear % 100, $i),
                'lecturer_code' => sprintf('D6%03d', $i),
                'name' => $fullName,
                'email_binus_edu' => "{$slug}@binus.edu",
                'email_binus_ac_id' => "{$slug}@binus.ac.id",
                'phone_number' => sprintf('+62 8%02d-%04d-%04d', mt_rand(11, 59), mt_rand(1000, 9999), mt_rand(1000, 9999)),
                'jja' => $jja,
                'latest_education' => $education,
                'status' => $isInactive ? 'Inactive' : 'Active',
                'status_reason' => $isInactive ? $inactiveReasons[($i - 43) % count($inactiveReasons)] : null,
                'gender' => $gender,
                'job_start_date' => sprintf('%04d-%02d-%02d', $startYear, $startMonth, $startDay),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('lecturers')->insert($lecturerRows);
        $lecturers = Lecturer::all()->values();

        // Assign 1-4 batches per lecturer in batch_lecturer
        $pivotRows = [];
        foreach ($lecturers as $idx => $lecturer) {
            $batchCount = ($idx % 4 === 0) ? 1 : (($idx % 4 === 1) ? 2 : (($idx % 4 === 2) ? 3 : 4));
            $pickedBatchNums = [];
            while (count($pickedBatchNums) < $batchCount) {
                // Favor newer batches (PPTI 15-26) for active lecturers, wider spread for senior lecturers
                $num = ($lecturer->status === 'Active' && mt_rand(1, 100) <= 65)
                    ? mt_rand(15, 26)
                    : mt_rand(1, 26);
                $pickedBatchNums[$num] = $batchIdByNumber[$num];
            }
            foreach ($pickedBatchNums as $batchId) {
                $pivotRows[] = [
                    'batch_id' => $batchId,
                    'lecturer_id' => $lecturer->id,
                ];
            }
        }
        DB::table('batch_lecturer')->insert($pivotRows);

        // 5. Students: 500 students spread across PPTI 1..26 (~19-20 per batch)
        $onLeaveReasons = [
            'Cuti Akademik (Kesehatan)',
            'Cuti Pribadi 1 Semester',
            'Keperluan Keluarga',
            'Pemulihan Medis',
        ];
        $dropoutReasons = [
            'Mengundurkan Diri',
            'Evaluasi Akademik (IPK di bawah standar)',
            'Pindah Program Studi',
            'Tidak Melanjutkan Studi',
        ];

        $studentRows = [];
        $studentMeta = []; // Track batchNum & status for semester GPAs
        for ($i = 1; $i <= 500; $i++) {
            // Distribute evenly across batches 1..26 (batches 1..6 get 20, batches 7..26 get 19 => 120 + 380 = 500)
            $batchNum = (($i - 1) % 26) + 1;
            $batchId = $batchIdByNumber[$batchNum];

            $gender = ($i % 2 === 0) ? 'Female' : 'Male';
            $firstName = $this->pick($gender === 'Male' ? self::MALE_FIRST_NAMES : self::FEMALE_FIRST_NAMES);
            $lastName = $this->pick(self::LAST_NAMES);
            $name = "{$firstName} {$lastName}";

            // Approximate entry year: PPTI 26 ~ 2026, stepping back ~0.5 yr per batch (clamped 2013..2026)
            $entryYear = max(2013, min(2026, (int) round(2026 - (26 - $batchNum) * 0.5)));
            $dobYear = $entryYear - mt_rand(18, 19);
            $dob = sprintf('%04d-%02d-%02d', $dobYear, mt_rand(1, 12), mt_rand(1, 28));

            // Realistic status distribution based on batch cohort
            $roll = mt_rand(1, 100);
            if ($batchNum <= 18) {
                $status = ($roll <= 88) ? 'Graduated' : 'Dropout';
            } elseif ($batchNum <= 20) {
                if ($roll <= 45) {
                    $status = 'Graduated';
                } elseif ($roll <= 85) {
                    $status = 'Active';
                } elseif ($roll <= 93) {
                    $status = 'On Leave';
                } else {
                    $status = 'Dropout';
                }
            } else {
                if ($roll <= 84) {
                    $status = 'Active';
                } elseif ($roll <= 93) {
                    $status = 'On Leave';
                } else {
                    $status = 'Dropout';
                }
            }

            // Generate realistic GPA aligned with status
            if ($status === 'Dropout') {
                $gpa = round(mt_rand(175, 285) / 100, 2);
            } elseif ($status === 'Graduated') {
                $gpa = round(mt_rand(315, 399) / 100, 2);
            } else {
                $gpa = round(mt_rand(265, 398) / 100, 2);
            }

            $statusReason = null;
            $graduationDate = null;
            $graduationHonors = null;

            if ($status === 'On Leave') {
                $statusReason = $this->pick($onLeaveReasons);
            } elseif ($status === 'Dropout') {
                $statusReason = $this->pick($dropoutReasons);
            } elseif ($status === 'Graduated') {
                $gradYear = min(2026, $entryYear + 3);
                $gradMonth = ($batchNum % 2 === 0) ? 8 : 2;
                $gradDay = mt_rand(10, 26);
                $graduationDate = Carbon::create($gradYear, $gradMonth, $gradDay)->toDateString();

                if ($gpa >= 3.90) {
                    $graduationHonors = 'Summa Cum Laude';
                } elseif ($gpa >= 3.75) {
                    $graduationHonors = 'Magna Cum Laude';
                } elseif ($gpa >= 3.50) {
                    $graduationHonors = 'Cum Laude';
                }
            }

            $nimPrefix = sprintf('%02d', $entryYear % 100);
            $nim = sprintf('%s01%06d', $nimPrefix, 580000 + $i);
            $emailSlug = strtolower(preg_replace('/[^a-z]/i', '', $firstName)).'.'.strtolower(preg_replace('/[^a-z]/i', '', $lastName)).$i;

            $studentRows[] = [
                'nim' => $nim,
                'name' => $name,
                'batch_id' => $batchId,
                'class_id' => null,
                'status' => $status,
                'status_reason' => $statusReason,
                'graduation_date' => $graduationDate,
                'graduation_honors' => $graduationHonors,
                'gender' => $gender,
                'email' => "{$emailSlug}@binus.ac.id",
                'phone_number' => sprintf('+62 8%02d-%04d-%04d', mt_rand(11, 99), mt_rand(1000, 9999), mt_rand(1000, 9999)),
                'date_of_birth' => $dob,
                'cumulative_gpa' => $gpa,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $studentMeta[$nim] = [
                'batch_num' => $batchNum,
                'base_gpa' => $gpa,
                'status' => $status,
            ];
        }

        foreach (array_chunk($studentRows, 250) as $chunk) {
            DB::table('students')->insert($chunk);
        }

        $students = Student::all();

        // 6. Student Semester GPAs (2-6 periods per student, consistent with cumulative_gpa)
        $semesterGpaRows = [];
        $periodIds = $periods->pluck('id')->all();
        $totalPeriods = count($periodIds);

        foreach ($students as $student) {
            $meta = $studentMeta[$student->nim];
            $batchNum = $meta['batch_num'];
            $baseGpa = $meta['base_gpa'];

            $semCount = ($meta['status'] === 'Graduated')
                ? mt_rand(5, 6)
                : ($batchNum >= 25 ? mt_rand(1, 2) : mt_rand(2, 5));

            $startIdx = max(0, min($totalPeriods - $semCount, (int) floor(($batchNum - 1) / 26 * ($totalPeriods - $semCount))));
            $selectedPeriods = array_slice($periodIds, $startIdx, $semCount);

            $gpas = [];
            foreach ($selectedPeriods as $pId) {
                $delta = mt_rand(-22, 22) / 100;
                $semGpa = max(1.50, min(4.00, round($baseGpa + $delta, 2)));
                $gpas[] = $semGpa;
                $semesterGpaRows[] = [
                    'student_id' => $student->id,
                    'period_id' => $pId,
                    'gpa' => $semGpa,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($gpas !== []) {
                $avg = round(array_sum($gpas) / count($gpas), 2);
                // Keep Graduated honors consistent with recalculated cumulative_gpa
                $updates = ['cumulative_gpa' => $avg];
                if ($student->status === 'Graduated') {
                    if ($avg >= 3.90) {
                        $updates['graduation_honors'] = 'Summa Cum Laude';
                    } elseif ($avg >= 3.75) {
                        $updates['graduation_honors'] = 'Magna Cum Laude';
                    } elseif ($avg >= 3.50) {
                        $updates['graduation_honors'] = 'Cum Laude';
                    } else {
                        $updates['graduation_honors'] = null;
                    }
                }
                DB::table('students')->where('id', $student->id)->update($updates);
            }
        }

        foreach (array_chunk($semesterGpaRows, 500) as $chunk) {
            DB::table('student_semester_gpas')->insert($chunk);
        }

        // 7. Course Records (104 records across periods, courses, batches 1..26, lecturers)
        $courseRecordRows = [];
        $periodCounters = [];
        $recordSeq = 0;

        // Ensure every period & every course & every batch gets realistic coverage
        foreach ($periods as $pIdx => $period) {
            $recordsInPeriod = ($pIdx >= 6) ? 10 : 7; // More records in recent periods (2024-2026)
            for ($r = 0; $r < $recordsInPeriod; $r++) {
                $course = $courses[($recordSeq + $r) % $courses->count()];
                $lecturer = $lecturers[($recordSeq * 3 + $r) % $lecturers->count()];
                $batchNum = (($recordSeq + $pIdx) % 26) + 1;
                $batchId = $batchIdByNumber[$batchNum];

                $prefix = preg_match('/Semester\s+(\d+)\s*-\s*(\d{4})/i', $period->period_name, $m)
                    ? "CR-{$m[2]}-S{$m[1]}"
                    : "CR-P{$period->id}";
                $periodCounters[$prefix] = ($periodCounters[$prefix] ?? 0) + 1;
                $recordCode = sprintf('%s-%03d', $prefix, $periodCounters[$prefix]);

                $courseRecordRows[] = [
                    'course_id' => $course->id,
                    'lecturer_id' => $lecturer->id,
                    'period_id' => $period->id,
                    'batch_id' => $batchId,
                    'class_id' => null,
                    'record_code' => $recordCode,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $recordSeq++;
            }
        }
        DB::table('course_records')->insert($courseRecordRows);

        $courseRecords = CourseRecord::all();
        $latestPeriodId = $periods->last()->id;
        $studentsByBatch = $students->groupBy('batch_id');

        // 8. Lecturer Performances (IKADQ) & Student Grades
        $performanceRows = [];
        $gradeRows = [];
        $weightedLetters = ['A', 'A', 'A', 'A-', 'A-', 'A-', 'B+', 'B+', 'B', 'B', 'B-', 'C+', 'C', 'D'];

        foreach ($courseRecords as $record) {
            $performanceRows[] = [
                'lecturer_id' => $record->lecturer_id,
                'course_record_id' => $record->id,
                'ikadq' => round(mt_rand(315, 400) / 100, 2),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $batchStudents = $studentsByBatch->get($record->batch_id, collect());
            $takeCount = min($batchStudents->count(), mt_rand(12, 18));
            $enrolled = $batchStudents->shuffle()->take($takeCount);

            foreach ($enrolled as $student) {
                // Leave ~25% of grades in the latest period as in-progress (null)
                $inProgress = ($record->period_id === $latestPeriodId) && (mt_rand(1, 100) <= 25);
                if ($inProgress) {
                    $letter = null;
                    $numeric = null;
                    $assignment = null;
                    $project = null;
                    $midExam = null;
                    $finalExam = null;
                } else {
                    $letter = $this->pick($weightedLetters);
                    $numeric = StudentGrade::GRADE_POINTS[$letter];
                    $baseScore = match ($letter) {
                        'A' => 92,
                        'A-' => 86,
                        'B+' => 81,
                        'B' => 76,
                        'B-' => 71,
                        'C+' => 66,
                        'C' => 61,
                        'D' => 52,
                        default => 40,
                    };
                    $assignment = max(0, min(100, round($baseScore + mt_rand(-600, 600) / 100, 2)));
                    $project = max(0, min(100, round($baseScore + mt_rand(-600, 600) / 100, 2)));
                    $midExam = max(0, min(100, round($baseScore + mt_rand(-700, 600) / 100, 2)));
                    $finalExam = max(0, min(100, round($baseScore + mt_rand(-700, 600) / 100, 2)));
                }

                $gradeRows[] = [
                    'student_id' => $student->id,
                    'course_record_id' => $record->id,
                    'assignment_score' => $assignment,
                    'project_score' => $project,
                    'mid_exam_score' => $midExam,
                    'final_exam_score' => $finalExam,
                    'letter_grade' => $letter,
                    'numeric_grade' => $numeric,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($performanceRows, 500) as $chunk) {
            DB::table('lecturer_performances')->insert($chunk);
        }
        foreach (array_chunk($gradeRows, 500) as $chunk) {
            DB::table('student_grades')->insert($chunk);
        }
    }

    private function truncateAcademicTables(): void
    {
        Schema::disableForeignKeyConstraints();

        $tables = [
            'student_grades',
            'student_semester_gpas',
            'lecturer_performances',
            'course_records',
            'students',
            'batch_lecturer',
            'lecturers',
            'courses',
            'periods',
            'class_groups',
            'batches',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }

        Schema::enableForeignKeyConstraints();
    }

    /**
     * @template T
     *
     * @param  list<T>  $items
     * @return T
     */
    private function pick(array $items): mixed
    {
        return $items[mt_rand(0, count($items) - 1)];
    }
}
