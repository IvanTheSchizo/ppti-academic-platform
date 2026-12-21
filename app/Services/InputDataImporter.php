<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Course;
use App\Models\CourseRecord;
use App\Models\Lecturer;
use App\Models\LecturerPerformance;
use App\Models\Period;
use App\Models\Student;
use App\Models\StudentGrade;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Reads a CSV for one Input Data tab, validates each row and creates the records.
 * A header row is required; header names are matched case-insensitively and spaces count as underscores.
 */
class InputDataImporter
{
    public const MAX_ROWS = 5000;

    /** tab => column => required? */
    public const COLUMNS = [
        'student' => ['nim' => true, 'name' => true, 'batch' => true, 'status' => false, 'status_reason' => false, 'graduation_date' => false, 'graduation_honors' => false, 'gender' => false, 'email' => false, 'phone_number' => false, 'date_of_birth' => false, 'cumulative_gpa' => false],
        'lecturer' => ['lecturer_code' => true, 'name' => true, 'batch' => false, 'job_start_date' => false, 'jja' => false, 'latest_education' => false, 'status' => false, 'status_reason' => false, 'gender' => false, 'email_binus_edu' => false, 'email_binus_ac_id' => false, 'phone_number' => false],
        'course' => ['course_code' => true, 'course_name' => true, 'sks' => true],
        'course-record' => ['course_code' => true, 'period' => true, 'batch' => true, 'lecturer_code' => true, 'tle' => false, 'students' => false],
        'grades' => [
            'record_code' => true,
            'nim' => true,
            'assignment_score' => false,
            'project_score' => false,
            'mid_exam_score' => false,
            'final_exam_score' => false,
            'grade' => false,
        ],
    ];

    /** The column that identifies a row, used to spot duplicates inside one file. */
    private const KEY = [
        'student' => ['nim'],
        'lecturer' => ['lecturer_code'],
        'course' => ['course_code'],
        'course-record' => ['course_code', 'period', 'batch'],
        'grades' => ['record_code', 'nim'],
    ];

    public function columns(string $tab): array
    {
        return array_keys(self::COLUMNS[$tab]);
    }

    /**
     * One example data row aligned with columns($tab) for CSV template downloads.
     *
     * @return list<string>
     */
    public function exampleRow(string $tab): array
    {
        $examples = [
            'student' => [
                'nim' => '2601581001',
                'name' => 'Ayu Wijaya',
                'batch' => 'PPTI 26',
                'status' => 'Graduated',
                'status_reason' => '',
                'graduation_date' => '2026-08-20',
                'graduation_honors' => 'Cum Laude',
                'gender' => 'Female',
                'email' => 'ayu.wijaya@binus.ac.id',
                'phone_number' => '+62 812-3456-7890',
                'date_of_birth' => '2006-04-15',
                'cumulative_gpa' => '3.85',
            ],
            'lecturer' => [
                'lecturer_code' => 'D6001',
                'name' => 'Dr. Andi Pratama, M.Kom.',
                'batch' => 'PPTI 25; PPTI 26',
                'job_start_date' => '2020-08-01',
                'jja' => 'Lektor',
                'latest_education' => 'S3',
                'status' => 'Active',
                'status_reason' => '',
                'gender' => 'Male',
                'email_binus_edu' => 'andi.pratama@binus.edu',
                'email_binus_ac_id' => 'andi.pratama@binus.ac.id',
                'phone_number' => '+62 812-1111-2222',
            ],
            'course' => [
                'course_code' => 'COMP6047',
                'course_name' => 'Algorithm and Programming',
                'sks' => '4/2',
            ],
            'course-record' => [
                'course_code' => 'COMP6047',
                'period' => 'Semester 1 - 2026',
                'batch' => 'PPTI 26',
                'lecturer_code' => 'D6001',
                'tle' => '3.85',
                'students' => '2601581001; 2601581002',
            ],
            'grades' => [
                'record_code' => 'CR-2026-S1-001',
                'nim' => '2601581001',
                'assignment_score' => '88.00',
                'project_score' => '92.00',
                'mid_exam_score' => '85.00',
                'final_exam_score' => '90.00',
                'grade' => 'A',
            ],
        ];

        $row = $examples[$tab] ?? [];

        return array_map(fn (string $column): string => $row[$column] ?? '', $this->columns($tab));
    }

    /**
     * @param  string|resource  $source  Local file path or readable stream
     * @return array{rows: list<array<string, string>>, errors: list<string>} rows are keyed by column and carry a "_line" number
     */
    public function parse(mixed $source, string $tab): array
    {
        if (is_resource($source)) {
            $handle = fopen('php://temp', 'r+');
            if (! $handle) {
                return ['rows' => [], 'errors' => ['The file could not be read.']];
            }

            stream_copy_to_stream($source, $handle);
            fclose($source);
            rewind($handle);
        } else {
            $handle = @fopen((string) $source, 'r');

            if (! $handle) {
                return ['rows' => [], 'errors' => ['The file could not be read.']];
            }
        }

        $firstLine = (string) fgets($handle);
        rewind($handle);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $header = fgetcsv($handle, null, $delimiter, '"', '');
        $header = array_map(
            fn ($name) => str_replace([' ', '-'], '_', strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $name)))),
            $header ?: []
        );

        if ($tab === 'course-record' && ! in_array('tle', $header, true)) {
            $header = array_map(fn ($name) => $name === 'ikadq' ? 'tle' : $name, $header);
        }

        $missing = array_diff(array_keys(array_filter(self::COLUMNS[$tab])), $header);

        if ($missing !== []) {
            fclose($handle);

            return ['rows' => [], 'errors' => ['Missing required column(s): '.implode(', ', $missing).'.']];
        }

        $rows = [];
        $errors = [];
        $line = 1;

        while (($values = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $line++;

            if ($values === [null] || count(array_filter($values, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                $errors[] = 'Only the first '.self::MAX_ROWS.' rows are read.';
                break;
            }

            $row = ['_line' => $line];

            foreach (array_keys(self::COLUMNS[$tab]) as $column) {
                $index = array_search($column, $header, true);
                $row[$column] = $index === false ? '' : trim((string) ($values[$index] ?? ''));
            }

            $rows[] = $row;
        }

        fclose($handle);

        return ['rows' => $rows, 'errors' => $errors];
    }

    /**
     * Validate one row. $seen tracks the keys already used in this file.
     *
     * @return array{0: array|null, 1: list<string>} the data to create (null when invalid) and the error messages
     */
    public function process(string $tab, array $row, array &$seen): array
    {
        $key = $tab.'|'.strtolower(implode('|', array_map(fn ($c) => $row[$c], self::KEY[$tab])));

        if (isset($seen[$key])) {
            return [null, ['Duplicate of row '.$seen[$key].' in this file.']];
        }

        $seen[$key] = $row['_line'];

        [$data, $errors] = match ($tab) {
            'student' => $this->student($row),
            'lecturer' => $this->lecturer($row, $seen),
            'course' => $this->course($row),
            'course-record' => $this->courseRecord($row),
            'grades' => $this->grade($row),
        };

        return [$errors === [] ? $data : null, $errors];
    }

    public function create(string $tab, array $data): void
    {
        match ($tab) {
            'student' => $this->createStudent($data),
            'lecturer' => $this->createLecturer($data),
            'course' => $this->createCourse($data),
            'course-record' => $this->createCourseRecord($data),
            'grades' => $this->createGrade($data),
        };
    }

    private function student(array $row): array
    {
        $errors = [];
        $notices = [];
        $existing = $row['nim'] !== '' ? Student::where('nim', $row['nim'])->first() : null;
        $dob = $this->date($row['date_of_birth'], $errors);

        $batch = null;
        if ($row['batch'] === '') {
            $errors[] = 'The batch field is required.';
        } elseif (mb_strlen($row['batch']) > 255) {
            $errors[] = 'Batch may not be greater than 255 characters.';
        } else {
            $batch = Batch::where('batch_name', $row['batch'])->first();
            if (! $batch) {
                $notices[] = "Batch \"{$row['batch']}\" will be created automatically.";
            }
        }

        $status = $row['status'] ?: ($existing?->status ?? 'Active');
        $rawReason = $this->nullable($row['status_reason'] ?? '');
        $statusReason = in_array($status, Student::REASON_STATUSES, true)
            ? ($rawReason ?? $existing?->status_reason)
            : null;

        $rawGraduationDate = trim((string) ($row['graduation_date'] ?? ''));
        $parsedGraduationDate = $rawGraduationDate !== ''
            ? $this->date($rawGraduationDate, $errors, 'Graduation date', true)
            : $existing?->graduation_date?->toDateString();
        $graduationDate = $status === 'Graduated' ? $parsedGraduationDate : null;

        $rawHonors = $this->nullable($row['graduation_honors'] ?? '');
        $graduationHonors = $status === 'Graduated'
            ? ($rawHonors ?? $existing?->graduation_honors)
            : null;

        $validator = Validator::make([
            'nim' => $row['nim'],
            'name' => $row['name'],
            'status' => $status,
            'status_reason' => $statusReason,
            'graduation_honors' => $graduationHonors,
            'gender' => $this->nullable($row['gender']),
            'email' => $this->nullable($row['email']),
            'phone_number' => $this->nullable($row['phone_number']),
            'cumulative_gpa' => $this->nullable($row['cumulative_gpa'] ?? ''),
        ], [
            'nim' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'status' => 'in:'.implode(',', Student::STATUSES),
            'status_reason' => 'nullable|string|max:1000',
            'graduation_honors' => 'nullable|in:'.implode(',', Student::GRADUATION_HONORS),
            'gender' => 'nullable|in:Male,Female',
            'email' => 'nullable|email|max:255',
            'phone_number' => 'nullable|string|max:30',
            'cumulative_gpa' => 'nullable|numeric|between:0,4',
        ]);

        $errors = array_merge($errors, $validator->errors()->all());

        if ($errors !== []) {
            return [null, $errors];
        }

        if ($existing) {
            $notices[] = "Existing student \"{$row['nim']}\" will be updated.";
        }

        $data = $validator->validated() + ['batch_id' => $batch?->id, 'date_of_birth' => $dob, 'graduation_date' => $graduationDate];

        // If the batch does not exist yet, keep its natural key in the preview payload.
        // It is resolved to an actual record only when the user confirms the import.
        if ($batch === null) {
            $data['_batch_name'] = $row['batch'];
        }

        if ($notices !== []) {
            $data['_notices'] = $notices;
        }

        return [$data, []];
    }

    private function lecturer(array $row, array &$seen): array
    {
        $errors = [];
        $notices = [];
        $existing = $row['lecturer_code'] !== '' ? Lecturer::where('lecturer_code', $row['lecturer_code'])->first() : null;

        $rawJobStartDate = trim((string) ($row['job_start_date'] ?? ''));
        $jobStartDate = $rawJobStartDate !== ''
            ? $this->date($rawJobStartDate, $errors, 'Job start date', true)
            : $existing?->job_start_date?->toDateString();

        $batchNames = array_values(array_unique(array_filter(array_map('trim', preg_split('/[;|]/', (string) ($row['batch'] ?? ''))))));
        foreach ($batchNames as $batchName) {
            if (mb_strlen($batchName) > 255) {
                $errors[] = "Batch \"{$batchName}\" may not be greater than 255 characters.";
            } elseif (! Batch::where('batch_name', $batchName)->exists()) {
                $notices[] = "Batch \"{$batchName}\" will be created automatically.";
            }
        }

        $status = $row['status'] !== '' ? $row['status'] : ($existing?->status ?? 'Active');
        $rawReason = $this->nullable($row['status_reason'] ?? '');
        $statusReason = in_array($status, Lecturer::REASON_STATUSES, true)
            ? ($rawReason ?? $existing?->status_reason)
            : null;

        if ($existing) {
            $input = [
                'lecturer_code' => $row['lecturer_code'],
                'name' => $row['name'] !== '' ? $row['name'] : $existing->name,
                'jja' => $row['jja'] !== '' ? $row['jja'] : $existing->jja,
                'latest_education' => $row['latest_education'] !== '' ? $row['latest_education'] : $existing->latest_education,
                'status' => $status,
                'status_reason' => $statusReason,
                'gender' => $row['gender'] !== '' ? $row['gender'] : $existing->gender,
                'email_binus_edu' => $row['email_binus_edu'] !== '' ? $row['email_binus_edu'] : $existing->email_binus_edu,
                'email_binus_ac_id' => $row['email_binus_ac_id'] !== '' ? $row['email_binus_ac_id'] : $existing->email_binus_ac_id,
                'phone_number' => $row['phone_number'] !== '' ? $row['phone_number'] : $existing->phone_number,
            ];
        } else {
            $input = [
                'lecturer_code' => $this->nullable($row['lecturer_code']),
                'name' => $this->nullable($row['name']),
                'jja' => $this->nullable($row['jja']),
                'latest_education' => $this->nullable($row['latest_education']),
                'status' => $status,
                'status_reason' => $statusReason,
                'gender' => $this->nullable($row['gender']),
                'email_binus_edu' => $this->nullable($row['email_binus_edu']),
                'email_binus_ac_id' => $this->nullable($row['email_binus_ac_id']),
                'phone_number' => $this->nullable($row['phone_number']),
            ];
        }

        $validator = Validator::make($input, [
            'lecturer_code' => 'required|string|max:20',
            'name' => 'required|string|max:255',
            'jja' => 'nullable|string|max:100',
            'latest_education' => 'nullable|string|max:50',
            'status' => 'in:'.implode(',', Lecturer::STATUSES),
            'status_reason' => 'nullable|string|max:1000',
            'gender' => 'nullable|in:Male,Female',
            'email_binus_edu' => ['nullable', 'email', 'max:255', Rule::unique('lecturers', 'email_binus_edu')->ignore($existing?->id)],
            'email_binus_ac_id' => ['nullable', 'email', 'max:255', Rule::unique('lecturers', 'email_binus_ac_id')->ignore($existing?->id)],
            'phone_number' => 'nullable|string|max:30',
        ]);

        $errors = array_merge($errors, $validator->errors()->all());

        $emailFields = [
            'email_binus_edu' => 'Email (binus.edu)',
            'email_binus_ac_id' => 'Email (binus.ac.id)',
        ];

        foreach ($emailFields as $field => $label) {
            if (! empty($input[$field])) {
                $emailKey = "lecturer_{$field}|".strtolower((string) $input[$field]);
                if (isset($seen[$emailKey])) {
                    $errors[] = "{$label} duplicates row {$seen[$emailKey]} in this file.";
                }
            }
        }

        if ($errors !== []) {
            return [null, $errors];
        }

        foreach (array_keys($emailFields) as $field) {
            if (! empty($input[$field])) {
                $emailKey = "lecturer_{$field}|".strtolower((string) $input[$field]);
                $seen[$emailKey] = $row['_line'];
            }
        }

        $data = $validator->validated() + ['job_start_date' => $jobStartDate];

        if ($batchNames !== []) {
            $data['_batch_names'] = $batchNames;
        }

        if ($existing) {
            $notices[] = "Existing lecturer \"{$row['lecturer_code']}\" will be updated.";
        }

        if ($notices !== []) {
            $data['_notices'] = $notices;
        }

        return [$data, []];
    }

    private function course(array $row): array
    {
        $validator = Validator::make(['course_code' => $row['course_code'], 'course_name' => $row['course_name'], 'sks' => $row['sks']], [
            'course_code' => 'required|string|max:20|unique:courses,course_code',
            'course_name' => 'required|string|max:255',
            'sks' => ['required', 'regex:/^\d+(\/\d+)?$/'],
        ], ['sks.regex' => 'SCU must look like 2 or 2/4.']);

        return [$validator->fails() ? null : $validator->validated(), $validator->errors()->all()];
    }

    private function createStudent(array $data): void
    {
        DB::transaction(function () use ($data) {
            $audit = app(AuditLogger::class);

            if (empty($data['batch_id']) && ! empty($data['_batch_name'])) {
                $batch = Batch::firstOrCreate(['batch_name' => $data['_batch_name']]);
                if ($batch->wasRecentlyCreated) {
                    $audit->record('CREATE', 'Batch', $batch->id, null, $audit->snapshot($batch, ['batch_name']));
                }

                $data['batch_id'] = $batch->id;
            }

            unset($data['_batch_name'], $data['_notices']);

            $fields = ['nim', 'name', 'batch_id', 'status', 'status_reason', 'graduation_date', 'graduation_honors', 'gender', 'email', 'phone_number', 'date_of_birth', 'cumulative_gpa'];
            $existing = Student::where('nim', $data['nim'])->first();

            if ($existing) {
                $old = $audit->snapshot($existing, $fields);
                $old['graduation_date'] = $existing->graduation_date?->toDateString();
                $data['cumulative_gpa'] = $data['cumulative_gpa'] !== null
                    ? round((float) $data['cumulative_gpa'], 2)
                    : $existing->cumulative_gpa;

                $existing->update($data);
                $existing->refresh();
                $new = $audit->snapshot($existing, $fields);
                $new['graduation_date'] = $existing->graduation_date?->toDateString();

                if ($old !== $new) {
                    $audit->record('UPDATE', 'Student', $existing->id, $old, $new);
                }

                return;
            }

            $data['cumulative_gpa'] = $data['cumulative_gpa'] !== null ? round((float) $data['cumulative_gpa'], 2) : 0;

            $student = Student::create($data);
            $snapshot = $audit->snapshot($student, $fields);
            $snapshot['graduation_date'] = $student->graduation_date?->toDateString();
            $audit->record('CREATE', 'Student', $student->id, null, $snapshot);
        });
    }

    private function createLecturer(array $data): void
    {
        DB::transaction(function () use ($data) {
            $audit = app(AuditLogger::class);
            $fields = [
                'lecturer_code', 'name', 'jja', 'latest_education', 'status', 'status_reason',
                'gender', 'email_binus_edu', 'email_binus_ac_id', 'phone_number', 'job_start_date',
            ];

            $batchNames = $data['_batch_names'] ?? [];
            unset($data['_notices'], $data['_batch_names']);

            $batchIds = [];
            foreach ($batchNames as $batchName) {
                $batch = Batch::firstOrCreate(['batch_name' => $batchName]);
                if ($batch->wasRecentlyCreated) {
                    $audit->record('CREATE', 'Batch', $batch->id, null, $audit->snapshot($batch, ['batch_name']));
                }
                $batchIds[] = $batch->id;
            }

            $existing = Lecturer::where('lecturer_code', $data['lecturer_code'])->first();

            if ($existing) {
                $existing->load('batches');
                $old = $audit->snapshot($existing, $fields);
                $old['job_start_date'] = $existing->job_start_date?->toDateString();
                $old['batches'] = implode(', ', $existing->sortedBatchNames()) ?: null;

                $updateData = [];
                foreach ($fields as $field) {
                    if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                        $updateData[$field] = $data[$field];
                    }
                }
                if (! in_array($data['status'] ?? $existing->status, Lecturer::REASON_STATUSES, true)) {
                    $updateData['status_reason'] = null;
                }

                $existing->update($updateData);
                if ($batchIds !== []) {
                    $existing->batches()->sync($batchIds);
                }

                $existing->refresh();
                $existing->load('batches');
                $new = $audit->snapshot($existing, $fields);
                $new['job_start_date'] = $existing->job_start_date?->toDateString();
                $new['batches'] = implode(', ', $existing->sortedBatchNames()) ?: null;

                if ($old !== $new) {
                    $audit->record('UPDATE', 'Lecturer', $existing->id, $old, $new);
                }

                return;
            }

            $lecturer = Lecturer::create($data);
            if ($batchIds !== []) {
                $lecturer->batches()->sync($batchIds);
            }
            $lecturer->load('batches');

            $snapshot = $audit->snapshot($lecturer, $fields);
            $snapshot['job_start_date'] = $lecturer->job_start_date?->toDateString();
            $snapshot['batches'] = implode(', ', $lecturer->sortedBatchNames()) ?: null;

            $audit->record('CREATE', 'Lecturer', $lecturer->id, null, $snapshot);
        });
    }

    private function createCourse(array $data): void
    {
        $course = Course::create($data);
        $audit = app(AuditLogger::class);
        $audit->record('CREATE', 'Course', $course->id, null, $audit->snapshot($course, ['course_code', 'course_name', 'sks']));
    }

    private function courseRecord(array $row): array
    {
        $errors = [];
        $notices = [];
        $course = Course::where('course_code', $row['course_code'])->first() ?? $errors[] = "Course \"{$row['course_code']}\" does not exist.";
        $lecturer = Lecturer::where('lecturer_code', $row['lecturer_code'])->first() ?? $errors[] = "Lecturer \"{$row['lecturer_code']}\" does not exist.";

        $period = null;
        if ($row['period'] === '') {
            $errors[] = 'The period field is required.';
        } elseif (mb_strlen($row['period']) > 255) {
            $errors[] = 'Period may not be greater than 255 characters.';
        } else {
            $period = Period::where('period_name', $row['period'])->first();
            if (! $period) {
                $notices[] = "Period \"{$row['period']}\" will be created automatically.";
            }
        }

        $batch = null;
        if ($row['batch'] === '') {
            $errors[] = 'The batch field is required.';
        } elseif (mb_strlen($row['batch']) > 255) {
            $errors[] = 'Batch may not be greater than 255 characters.';
        } else {
            $batch = Batch::where('batch_name', $row['batch'])->first();
            if (! $batch) {
                $notices[] = "Batch \"{$row['batch']}\" will be created automatically.";
            }
        }

        $students = [];

        foreach (array_filter(array_map('trim', preg_split('/[;|]/', $row['students']))) as $nim) {
            $student = Student::where('nim', $nim)->first();
            $student ? $students[] = $student->id : $errors[] = "Student \"{$nim}\" does not exist.";
        }

        if ($row['tle'] !== '' && (! is_numeric($row['tle']) || $row['tle'] < 0 || $row['tle'] > 4)) {
            $errors[] = 'TLE must be a number between 0 and 4.';
        }

        if ($errors === [] && $period !== null && $batch !== null && CourseRecord::where(['course_id' => $course->id, 'period_id' => $period->id, 'batch_id' => $batch->id])->exists()) {
            $errors[] = 'A course record for this course, period and batch already exists.';
        }

        if ($errors !== []) {
            return [null, $errors];
        }

        $data = [
            'course_id' => $course->id,
            'period_id' => $period?->id,
            'batch_id' => $batch?->id,
            'lecturer_id' => $lecturer->id,
            'ikadq' => $row['tle'] === '' ? null : $row['tle'],
            'students' => array_values(array_unique($students)),
        ];

        if ($period === null) {
            $data['_period_name'] = $row['period'];
        }

        if ($batch === null) {
            $data['_batch_name'] = $row['batch'];
        }

        if ($notices !== []) {
            $data['_notices'] = $notices;
        }

        return [$data, []];
    }

    private function grade(array $row): array
    {
        $errors = [];
        $record = CourseRecord::where('record_code', $row['record_code'])->first() ?? $errors[] = "Course record \"{$row['record_code']}\" does not exist.";
        $student = Student::where('nim', $row['nim'])->first() ?? $errors[] = "Student \"{$row['nim']}\" does not exist.";
        $grade = strtoupper($row['grade']);

        if ($grade !== '' && ! array_key_exists($grade, StudentGrade::GRADE_POINTS)) {
            $errors[] = 'Grade must be one of '.implode(', ', array_keys(StudentGrade::GRADE_POINTS)).'.';
        }

        $scores = [];
        foreach ([
            'assignment_score' => 'Assignment score',
            'project_score' => 'Project score',
            'mid_exam_score' => 'Mid exam score',
            'final_exam_score' => 'Final exam score',
        ] as $col => $label) {
            $raw = trim((string) ($row[$col] ?? ''));
            if ($raw === '') {
                $scores[$col] = null;
            } elseif (! is_numeric($raw) || (float) $raw < 0 || (float) $raw > 100) {
                $errors[] = "{$label} must be a number between 0 and 100.";
            } else {
                $scores[$col] = round((float) $raw, 2);
            }
        }

        return [$errors ? null : [
            'course_record_id' => $record->id,
            'student_id' => $student->id,
            'letter_grade' => $grade ?: null,
            ...$scores,
        ], $errors];
    }

    private function createCourseRecord(array $data): void
    {
        DB::transaction(function () use ($data) {
            $audit = app(AuditLogger::class);

            if (empty($data['period_id']) && ! empty($data['_period_name'])) {
                $period = Period::firstOrCreate(['period_name' => $data['_period_name']]);
                if ($period->wasRecentlyCreated) {
                    $audit->record('CREATE', 'Period', $period->id, null, $audit->snapshot($period, ['period_name', 'start_date', 'end_date']));
                }

                $data['period_id'] = $period->id;
            }

            if (empty($data['batch_id']) && ! empty($data['_batch_name'])) {
                $batch = Batch::firstOrCreate(['batch_name' => $data['_batch_name']]);
                if ($batch->wasRecentlyCreated) {
                    $audit->record('CREATE', 'Batch', $batch->id, null, $audit->snapshot($batch, ['batch_name']));
                }

                $data['batch_id'] = $batch->id;
            }

            unset($data['_period_name'], $data['_batch_name'], $data['_notices']);

            $record = CourseRecord::create([
                'course_id' => $data['course_id'], 'period_id' => $data['period_id'], 'batch_id' => $data['batch_id'],
                'lecturer_id' => $data['lecturer_id'], 'record_code' => CourseRecord::nextCodeFor(Period::find($data['period_id'])),
            ]);

            if ($data['ikadq'] !== null) {
                LecturerPerformance::create(['lecturer_id' => $data['lecturer_id'], 'course_record_id' => $record->id, 'ikadq' => $data['ikadq']]);
            }

            $audit->record('CREATE', 'CourseRecord', $record->id, null, [
                'course_record' => $audit->snapshot($record, ['record_code', 'course_id', 'period_id', 'batch_id', 'lecturer_id']),
                'ikadq' => $data['ikadq'],
            ]);

            foreach ($data['students'] as $studentId) {
                $grade = StudentGrade::create(['student_id' => $studentId, 'course_record_id' => $record->id]);
                $audit->record('CREATE', 'StudentGrade', $grade->id, null, $audit->snapshot($grade, ['student_id', 'course_record_id', 'letter_grade', 'numeric_grade']));
            }
        });
    }

    private function createGrade(array $data): void
    {
        $letter = $data['letter_grade'];
        $audit = app(AuditLogger::class);
        $auditFields = [
            'student_id', 'course_record_id', 'assignment_score', 'project_score',
            'mid_exam_score', 'final_exam_score', 'letter_grade', 'numeric_grade',
        ];
        $grade = StudentGrade::firstOrNew(['student_id' => $data['student_id'], 'course_record_id' => $data['course_record_id']]);
        $wasExisting = $grade->exists;
        $old = $wasExisting ? $audit->snapshot($grade, $auditFields) : null;
        $grade->fill([
            'assignment_score' => $data['assignment_score'] !== null ? $data['assignment_score'] : $grade->assignment_score,
            'project_score' => $data['project_score'] !== null ? $data['project_score'] : $grade->project_score,
            'mid_exam_score' => $data['mid_exam_score'] !== null ? $data['mid_exam_score'] : $grade->mid_exam_score,
            'final_exam_score' => $data['final_exam_score'] !== null ? $data['final_exam_score'] : $grade->final_exam_score,
            'letter_grade' => $letter,
            'numeric_grade' => $letter ? StudentGrade::GRADE_POINTS[$letter] : null,
        ]);
        if (! $wasExisting || $grade->isDirty()) {
            $grade->save();
            $audit->record($wasExisting ? 'UPDATE' : 'CREATE', 'StudentGrade', $grade->id, $old, $audit->snapshot($grade, $auditFields));
        }
    }

    private function date(string $value, array &$errors, string $label = 'Date of birth', bool $allowFuture = false): ?string
    {
        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value);
            } catch (\Throwable) {
                continue;
            }

            if ($date->format($format) === $value && ($allowFuture || $date->lte(today()))) {
                return $date->toDateString();
            }
        }

        $errors[] = $allowFuture
            ? "{$label} must be YYYY-MM-DD or DD/MM/YYYY."
            : "{$label} must be YYYY-MM-DD or DD/MM/YYYY and not in the future.";

        return null;
    }

    private function nullable(string $value): ?string
    {
        return $value === '' ? null : $value;
    }
}
