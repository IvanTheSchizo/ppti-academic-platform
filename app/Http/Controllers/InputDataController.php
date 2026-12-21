<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Course;
use App\Models\CourseRecord;
use App\Models\Lecturer;
use App\Models\LecturerPerformance;
use App\Models\Period;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InputDataController extends Controller
{
    public const TABS = ['batch', 'period', 'student', 'lecturer', 'course', 'course-record', 'grades'];

    /** Tabs with CSV import support. Batch and period are entered through their forms. */
    public const IMPORT_TABS = ['student', 'lecturer', 'course', 'course-record', 'grades'];

    public function index()
    {
        return redirect()->route('input-data.show', 'student');
    }

    public function show(string $tab)
    {
        $data = match ($tab) {
            'batch' => [
                'batchesList' => Batch::withCount('students')
                    ->orderBy('batch_name')
                    ->get(),
            ],
            'period' => [
                'periodsList' => Period::withCount('courseRecords')
                    ->orderByDesc('start_date')
                    ->get(),
            ],
            'student' => [
                'batches' => $this->batches(),
                'periods' => Period::orderBy('start_date')->get(['id', 'period_name']),
            ],
            'lecturer' => ['batches' => $this->batches()],
            'course-record' => [
                'courses' => Course::orderBy('course_code')->get(),
                'periods' => Period::orderBy('start_date')->get(['id', 'period_name']),
                'batches' => $this->batches(),
                'lecturers' => Lecturer::orderBy('name')->get(['id', 'name', 'lecturer_code']),
                'initialStudents' => $this->studentRows(old('students', [])),
            ],
            'grades' => [
                'records' => CourseRecord::with(['course', 'period', 'batch'])->orderBy('record_code')->get(),
                'initialStudents' => $this->studentRows(array_keys(old('grades', [])), old('grades', [])),
            ],
            default => [],
        };

        return view('input-data.show', ['tab' => $tab] + $data);
    }

    public function store(Request $request, string $tab, AuditLogger $auditLogger)
    {
        $message = match ($tab) {
            'batch' => $this->storeBatch($request, $auditLogger),
            'period' => $this->storePeriod($request, $auditLogger),
            'student' => $this->storeStudent($request, $auditLogger),
            'lecturer' => $this->storeLecturer($request, $auditLogger),
            'course' => $this->storeCourse($request, $auditLogger),
            'course-record' => $this->storeCourseRecord($request, $auditLogger),
            'grades' => $this->storeGrades($request, $auditLogger),
        };

        return redirect()->route('input-data.show', $tab)->with('success', $message);
    }

    /**
     * JSON: students matching a name/NIM search, or every student in a batch.
     */
    public function searchStudents(Request $request)
    {
        $query = Student::with('batch')->orderBy('nim');

        // Hide students already enrolled in this course record.
        if ($request->filled('exclude_record')) {
            $query->whereNotIn('id', StudentGrade::where('course_record_id', $request->integer('exclude_record'))->select('student_id'));
        }

        if ($request->filled('batch_id')) {
            $query->where('batch_id', $request->integer('batch_id'))->limit(300);
        } else {
            $q = trim((string) $request->input('q'));

            if ($q === '') {
                return response()->json([]);
            }

            $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('nim', 'like', "%{$q}%"))->limit(8);
        }

        return response()->json($query->get()->map(fn ($student) => $this->studentRow($student)));
    }

    /**
     * JSON: the students already enrolled in a course record, with their letter grade.
     */
    public function recordStudents(CourseRecord $courseRecord)
    {
        $grades = $courseRecord->studentGrades()->with('student.batch')->get();

        return response()->json(
            $grades->sortBy(fn ($grade) => $grade->student->nim)
                ->map(fn ($grade) => $this->studentRow($grade->student, $grade->letter_grade, [
                    'assignment_score' => $grade->assignment_score,
                    'project_score' => $grade->project_score,
                    'mid_exam_score' => $grade->mid_exam_score,
                    'final_exam_score' => $grade->final_exam_score,
                ]))
                ->values()
        );
    }

    private function storeBatch(Request $request, AuditLogger $auditLogger): string
    {
        $validated = $request->validate([
            'batch_name' => ['required', 'string', 'max:15', 'unique:batches,batch_name'],
            'binus_batch_code' => ['nullable', 'string', 'max:15', 'unique:batches,binus_batch_code'],
        ], [
            'batch_name.unique' => 'That PPTI batch already exists.',
            'binus_batch_code.unique' => 'That BINUS batch code already exists.',
        ]);

        $validated['binus_batch_code'] = filled($validated['binus_batch_code'] ?? null)
            ? trim((string) $validated['binus_batch_code'])
            : null;

        $batch = Batch::create($validated);
        $auditLogger->record('CREATE', 'Batch', $batch->id, null, $auditLogger->snapshot($batch, ['batch_name', 'binus_batch_code']));

        return 'Batch added successfully.';
    }

    private function storePeriod(Request $request, AuditLogger $auditLogger): string
    {
        $validated = $request->validate([
            'period_name' => ['required', 'string', 'max:255', 'unique:periods,period_name'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'period_name.unique' => 'That period name already exists.',
            'end_date.after_or_equal' => 'The end date must be the same as or later than the start date.',
        ]);

        $period = Period::create($validated);
        $auditLogger->record('CREATE', 'Period', $period->id, null, $auditLogger->snapshot($period, ['period_name', 'start_date', 'end_date']));

        return 'Period added successfully.';
    }

    private function storeStudent(Request $request, AuditLogger $auditLogger): string
    {
        $validated = $request->validate([
            'nim' => 'required|string|max:255|unique:students,nim',
            'name' => 'required|string|max:255',
            'batch_id' => 'required|exists:batches,id',
            'status' => 'required|in:'.implode(',', Student::STATUSES),
            'status_reason' => 'nullable|string|max:1000',
            'graduation_date' => 'nullable|date',
            'graduation_honors' => 'nullable|in:'.implode(',', Student::GRADUATION_HONORS),
            'gender' => 'nullable|in:Male,Female',
            'email' => 'nullable|email|max:255',
            'phone_number' => 'nullable|string|max:30',
            'date_of_birth' => 'nullable|date|before_or_equal:today',
            'semesters' => 'nullable|array',
            'semesters.*.period_id' => 'required|distinct|exists:periods,id',
            'semesters.*.gpa' => 'required|numeric|between:0,4',
        ], [
            'semesters.*.period_id.required' => 'Select a period for every semester GPA row.',
            'semesters.*.period_id.distinct' => 'Each semester can only be listed once.',
            'semesters.*.gpa.required' => 'Enter a GPA for every semester row.',
            'semesters.*.gpa.between' => 'Semester GPA must be between 0.00 and 4.00.',
        ]);

        $semesters = collect($validated['semesters'] ?? []);
        unset($validated['semesters']);
        $validated['cumulative_gpa'] = $semesters->isEmpty() ? 0 : round($semesters->avg('gpa'), 2);
        if (! in_array($validated['status'], Student::REASON_STATUSES, true)) {
            $validated['status_reason'] = null;
        }
        if ($validated['status'] !== 'Graduated') {
            $validated['graduation_date'] = null;
            $validated['graduation_honors'] = null;
        }

        DB::transaction(function () use ($validated, $semesters, $auditLogger) {
            $student = Student::create($validated);
            $snapshot = $auditLogger->snapshot($student, ['nim', 'name', 'batch_id', 'status', 'status_reason', 'graduation_date', 'graduation_honors', 'gender', 'email', 'phone_number', 'date_of_birth', 'cumulative_gpa']);
            $snapshot['graduation_date'] = $student->graduation_date?->toDateString();
            $auditLogger->record('CREATE', 'Student', $student->id, null, $snapshot);

            $student->semesterGpas()->createMany(
                $semesters->map(fn ($row) => ['period_id' => $row['period_id'], 'gpa' => $row['gpa']])->all()
            );
        });

        return 'Student added successfully.';
    }

    private function storeLecturer(Request $request, AuditLogger $auditLogger): string
    {
        $validated = $request->validate([
            'lecturer_code' => 'required|string|max:20|unique:lecturers,lecturer_code',
            'name' => 'required|string|max:255',
            'jja' => 'nullable|string|max:100',
            'latest_education' => 'nullable|string|max:50',
            'status' => 'required|in:'.implode(',', Lecturer::STATUSES),
            'status_reason' => 'nullable|string|max:1000',
            'gender' => 'nullable|in:Male,Female',
            'email_binus_edu' => 'nullable|email|max:255|unique:lecturers,email_binus_edu',
            'email_binus_ac_id' => 'nullable|email|max:255|unique:lecturers,email_binus_ac_id',
            'phone_number' => 'nullable|string|max:30',
            'job_start_date' => 'nullable|date',
            'batch_ids' => 'nullable|array',
            'batch_ids.*' => 'exists:batches,id',
        ]);

        if (! in_array($validated['status'], Lecturer::REASON_STATUSES, true)) {
            $validated['status_reason'] = null;
        }

        DB::transaction(function () use ($validated, $auditLogger) {
            $lecturer = Lecturer::create(collect($validated)->except('batch_ids')->all());
            $lecturer->batches()->sync($validated['batch_ids'] ?? []);
            $lecturer->load('batches');

            $snapshot = $auditLogger->snapshot($lecturer, [
                'lecturer_code', 'name', 'jja', 'latest_education', 'status', 'status_reason',
                'gender', 'email_binus_edu', 'email_binus_ac_id', 'phone_number', 'job_start_date',
            ]);
            $snapshot['job_start_date'] = $lecturer->job_start_date?->toDateString();
            $snapshot['batches'] = implode(', ', $lecturer->sortedBatchNames()) ?: null;

            $auditLogger->record('CREATE', 'Lecturer', $lecturer->id, null, $snapshot);
        });

        return 'Lecturer added successfully.';
    }

    private function storeCourse(Request $request, AuditLogger $auditLogger): string
    {
        $validated = $request->validate([
            'course_code' => 'required|string|max:20|unique:courses,course_code',
            'course_name' => 'required|string|max:255',
            'sks' => ['required', 'regex:/^\d+(\/\d+)?$/'],
        ], [
            'sks.regex' => 'SCU must be a number or two numbers separated by a slash, e.g. 2/4.',
        ]);

        $course = Course::create($validated);
        $auditLogger->record('CREATE', 'Course', $course->id, null, $auditLogger->snapshot($course, ['course_code', 'course_name', 'sks']));

        return 'Course added successfully.';
    }

    private function storeCourseRecord(Request $request, AuditLogger $auditLogger): string
    {
        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'period_id' => 'required|exists:periods,id',
            'batch_id' => [
                'required', 'exists:batches,id',
                Rule::unique('course_records', 'batch_id')
                    ->where('course_id', $request->input('course_id'))
                    ->where('period_id', $request->input('period_id')),
            ],
            'lecturer_id' => 'required|exists:lecturers,id',
            'ikadq' => 'nullable|numeric|between:0,4',
            'students' => 'nullable|array',
            'students.*' => 'exists:students,id|distinct',
        ], [
            'batch_id.unique' => 'A course record for this course, period and batch already exists.',
        ]);

        DB::transaction(function () use ($validated, $auditLogger) {
            $record = CourseRecord::create([
                'course_id' => $validated['course_id'],
                'period_id' => $validated['period_id'],
                'batch_id' => $validated['batch_id'],
                'lecturer_id' => $validated['lecturer_id'],
                'record_code' => CourseRecord::nextCodeFor(Period::find($validated['period_id'])),
            ]);

            $ikadq = filled($validated['ikadq'] ?? null) ? $validated['ikadq'] : null;

            if ($ikadq !== null) {
                LecturerPerformance::create([
                    'lecturer_id' => $validated['lecturer_id'],
                    'course_record_id' => $record->id,
                    'ikadq' => $ikadq,
                ]);
            }

            $auditLogger->record('CREATE', 'CourseRecord', $record->id, null, [
                'course_record' => $auditLogger->snapshot($record, ['record_code', 'course_id', 'period_id', 'batch_id', 'lecturer_id']),
                'ikadq' => $ikadq,
            ]);

            foreach ($validated['students'] ?? [] as $studentId) {
                $grade = StudentGrade::create(['student_id' => $studentId, 'course_record_id' => $record->id]);
                $auditLogger->record('CREATE', 'StudentGrade', $grade->id, null, $auditLogger->snapshot($grade, ['student_id', 'course_record_id', 'letter_grade', 'numeric_grade']));
            }
        });

        return 'Course record added successfully.';
    }

    private function storeGrades(Request $request, AuditLogger $auditLogger): string
    {
        $validated = $request->validate([
            'course_record_id' => 'required|exists:course_records,id',
            'grades' => 'required|array|min:1',
            'grades.*' => ['nullable', Rule::in(array_keys(StudentGrade::GRADE_POINTS))],
            'assignment_scores' => 'nullable|array',
            'assignment_scores.*' => 'nullable|numeric|between:0,100',
            'project_scores' => 'nullable|array',
            'project_scores.*' => 'nullable|numeric|between:0,100',
            'mid_exam_scores' => 'nullable|array',
            'mid_exam_scores.*' => 'nullable|numeric|between:0,100',
            'final_exam_scores' => 'nullable|array',
            'final_exam_scores.*' => 'nullable|numeric|between:0,100',
        ], [
            'grades.required' => 'Add at least one student.',
            'grades.min' => 'Add at least one student.',
            'grades.*.in' => 'Pick a valid letter grade for every student.',
        ]);

        $studentIds = array_keys($validated['grades']);

        if (Student::whereIn('id', $studentIds)->count() !== count($studentIds)) {
            abort(422, 'Unknown student in the list.');
        }

        $auditFields = [
            'student_id', 'course_record_id', 'assignment_score', 'project_score',
            'mid_exam_score', 'final_exam_score', 'letter_grade', 'numeric_grade',
        ];

        DB::transaction(function () use ($validated, $studentIds, $auditLogger, $auditFields) {
            $recordId = $validated['course_record_id'];

            $removedGrades = StudentGrade::where('course_record_id', $recordId)->whereNotIn('student_id', $studentIds)->get();
            foreach ($removedGrades as $removed) {
                $auditLogger->record('DELETE', 'StudentGrade', $removed->id, $auditLogger->snapshot($removed, $auditFields), null);
                $removed->delete();
            }

            foreach ($validated['grades'] as $studentId => $letter) {
                $grade = StudentGrade::firstOrNew(['student_id' => $studentId, 'course_record_id' => $recordId]);
                $wasExisting = $grade->exists;
                $old = $wasExisting ? $auditLogger->snapshot($grade, $auditFields) : null;

                $assignment = $validated['assignment_scores'][$studentId] ?? null;
                $project = $validated['project_scores'][$studentId] ?? null;
                $midExam = $validated['mid_exam_scores'][$studentId] ?? null;
                $finalExam = $validated['final_exam_scores'][$studentId] ?? null;

                $grade->fill([
                    'assignment_score' => filled($assignment) ? round((float) $assignment, 2) : null,
                    'project_score' => filled($project) ? round((float) $project, 2) : null,
                    'mid_exam_score' => filled($midExam) ? round((float) $midExam, 2) : null,
                    'final_exam_score' => filled($finalExam) ? round((float) $finalExam, 2) : null,
                    'letter_grade' => $letter,
                    'numeric_grade' => $letter ? StudentGrade::GRADE_POINTS[$letter] : null,
                ]);
                if (! $wasExisting || $grade->isDirty()) {
                    $grade->save();
                    $auditLogger->record($wasExisting ? 'UPDATE' : 'CREATE', 'StudentGrade', $grade->id, $old, $auditLogger->snapshot($grade, $auditFields));
                }
            }
        });

        return 'Grades saved successfully.';
    }

    private function batches()
    {
        return Batch::all()
            ->sortBy(fn ($batch) => (int) preg_replace('/\D/', '', $batch->batch_name), SORT_NUMERIC)
            ->values();
    }

    /**
     * Rows for the student picker when a form is re-shown after a validation error.
     */
    private function studentRows(array $ids, array $grades = []): array
    {
        if ($ids === []) {
            return [];
        }

        return Student::with('batch')
            ->whereIn('id', $ids)
            ->orderBy('nim')
            ->get()
            ->map(fn ($student) => $this->studentRow($student, $grades[$student->id] ?? null))
            ->all();
    }

    private function studentRow(Student $student, ?string $grade = null, array $scores = []): array
    {
        return [
            'id' => $student->id,
            'nim' => $student->nim,
            'name' => $student->name,
            'batch' => $student->batch?->batch_name ?? '-',
            'grade' => $grade,
            'assignment_score' => $scores['assignment_score'] ?? null,
            'project_score' => $scores['project_score'] ?? null,
            'mid_exam_score' => $scores['mid_exam_score'] ?? null,
            'final_exam_score' => $scores['final_exam_score'] ?? null,
        ];
    }
}
