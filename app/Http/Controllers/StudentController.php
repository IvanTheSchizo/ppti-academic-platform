<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Period;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Services\ProfilePhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    /**
     * Display a paginated listing of students (View or JSON).
     */
    public function index(Request $request)
    {
        $query = $this->filteredStudentsQuery($request);
        $exportStudents = (clone $query)->get();

        // Calculate Stat Bar Metrics for the active search/filters
        $stats = [
            'total' => $exportStudents->count(),
            'active' => $exportStudents->where('status', 'Active')->count(),
            'graduated' => $exportStudents->where('status', 'Graduated')->count(),
            'on_leave' => $exportStudents->where('status', 'On Leave')->count(),
            'dropout' => $exportStudents->where('status', 'Dropout')->count(),
        ];

        // Paginate and Retain Active Query String
        $perPage = max((int) $request->input('per_page', 10), 1);
        $students = $query->paginate($perPage)->withQueryString();

        // Respond with JSON if requested via API
        if ($request->wantsJson()) {
            return response()->json($students);
        }

        // Dynamic options for the filter dropdowns
        $batches = Batch::all()->sortBy(function ($batch) {
            return (int) preg_replace('/\D/', '', $batch->batch_name);
        }, SORT_NUMERIC)->values();

        return view('students.index', compact('students', 'exportStudents', 'stats', 'batches'));
    }

    public function export(Request $request)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="students_'.date('Y-m-d').'.csv"',
        ];

        $ids = array_values(array_filter((array) $request->input('ids', [])));
        $query = $this->filteredStudentsQuery($request)
            ->when($ids !== [], fn ($q) => $q->whereIn('students.id', $ids));

        $callback = function () use ($query) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Batch', 'Student ID', 'Name', 'Status', 'Reason', 'Graduation Date', 'Honors', 'GPA']);

            $query->chunk(200, function ($students) use ($file) {
                foreach ($students as $student) {
                    fputcsv($file, [
                        $student->batch?->batch_name ?? '-',
                        $student->nim,
                        $student->name,
                        $student->status,
                        $student->status_reason ?? '-',
                        $student->graduation_date?->toDateString() ?? '-',
                        $student->graduation_honors ?? '-',
                        $student->cumulative_gpa,
                    ]);
                }
            });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function filteredStudentsQuery(Request $request)
    {
        $query = Student::with(['batch']);

        // Search (Name, NIM, or Batch)
        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->where(function ($sub) use ($q) {
                $sub->where('students.name', 'like', "%{$q}%")
                    ->orWhere('students.nim', 'like', "%{$q}%")
                    ->orWhereHas('batch', function ($bq) use ($q) {
                        $bq->where('batch_name', 'like', "%{$q}%")
                            ->orWhere('binus_batch_code', 'like', "%{$q}%");
                    });
            });
        }

        // Batch Filter (supports single scalar or multi-select array)
        $selectedBatches = $this->multiFilterValues($request, 'batch');

        if ($selectedBatches !== []) {
            $query->whereHas('batch', function ($q) use ($selectedBatches) {
                $q->whereIn('batch_name', $selectedBatches);
            });
        }

        // Status Filter
        $selectedStatuses = $this->multiFilterValues($request, 'status');

        if ($selectedStatuses !== []) {
            $query->whereIn('students.status', $selectedStatuses);
        }

        // GPA Range Filters
        if ($request->filled('gpa_min') && is_numeric($request->input('gpa_min'))) {
            $query->where('students.cumulative_gpa', '>=', (float) $request->input('gpa_min'));
        }
        if ($request->filled('gpa_max') && is_numeric($request->input('gpa_max'))) {
            $query->where('students.cumulative_gpa', '<=', (float) $request->input('gpa_max'));
        }

        // Sorting
        $sortColumn = $request->input('sort', 'name');
        $direction = strtolower($request->input('direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sortColumn === 'batch') {
            $query->leftJoin('batches', 'students.batch_id', '=', 'batches.id')
                ->select('students.*')
                ->orderBy('batches.id', $direction);
        } elseif ($sortColumn === 'gpa') {
            $query->orderBy('students.cumulative_gpa', $direction);
        } elseif (in_array($sortColumn, ['nim', 'name', 'status'])) {
            $query->orderBy("students.{$sortColumn}", $direction);
        } else {
            $query->latest('students.created_at');
        }

        return $query;
    }

    public function show(Request $request, Student $student)
    {
        $student->load('batch');

        if ($request->wantsJson()) {
            return response()->json($student);
        }

        $activeTab = $request->query('tab') === 'grades' ? 'grades' : 'overview';
        $semesterGpa = collect();
        $grades = null;
        $exportGrades = collect();

        if ($activeTab === 'grades') {
            $query = $this->gradesQuery($student, $request->input('q'));

            $transformGrade = function ($grade) {
                $record = $grade->courseRecord;

                return (object) [
                    'id' => $grade->id,
                    'period' => $record->period?->period_name ?? '-',
                    'course_id' => $record->course?->course_code ?? '-',
                    'course_name' => $record->course?->course_name ?? '-',
                    'lecturer' => $record->lecturer,
                    'sks' => $record->course?->sks ?? '-',
                    'assignment_score' => $grade->assignment_score,
                    'project_score' => $grade->project_score,
                    'mid_exam_score' => $grade->mid_exam_score,
                    'final_exam_score' => $grade->final_exam_score,
                    'grade' => $grade->letter_grade,
                ];
            };

            $exportGrades = (clone $query)->get()->map($transformGrade);

            $perPage = max((int) $request->input('per_page', 10), 1);
            $grades = $query->paginate($perPage)->withQueryString();
            $grades->getCollection()->transform($transformGrade);
        } else {
            // Average grade per period, oldest first, for the Grade Point chart
            $semesterGpa = $this->semesterAverages($student);
        }

        $batches = Batch::all()
            ->sortBy(fn ($batch) => (int) preg_replace('/\D/', '', $batch->batch_name), SORT_NUMERIC)
            ->values();

        $periods = Period::orderBy('start_date')->get(['id', 'period_name']);

        return view('students.profile', compact('student', 'activeTab', 'grades', 'exportGrades', 'semesterGpa', 'batches', 'periods'));
    }

    public function update(Request $request, Student $student, AuditLogger $auditLogger)
    {
        $validated = $request->validate([
            'nim' => 'required|string|max:255|unique:students,nim,'.$student->id,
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

        // Cumulative GPA is calculated from the semester GPAs.
        $validated['cumulative_gpa'] = $semesters->isEmpty() ? 0 : round($semesters->avg('gpa'), 2);
        if (! in_array($validated['status'], Student::REASON_STATUSES, true)) {
            $validated['status_reason'] = null;
        }
        if ($validated['status'] !== 'Graduated') {
            $validated['graduation_date'] = null;
            $validated['graduation_honors'] = null;
        }

        DB::transaction(function () use ($student, $validated, $semesters, $auditLogger) {
            $fields = ['nim', 'name', 'batch_id', 'status', 'status_reason', 'graduation_date', 'graduation_honors', 'gender', 'email', 'phone_number', 'date_of_birth', 'cumulative_gpa'];
            $oldStudent = $auditLogger->snapshot($student, $fields);
            $oldStudent['graduation_date'] = $student->graduation_date?->toDateString();
            $oldSemesters = $student->semesterGpas()->get(['period_id', 'gpa'])->map(fn ($row) => ['period_id' => $row->period_id, 'gpa' => $row->gpa])->all();
            $student->update($validated);

            $student->semesterGpas()->delete();
            $student->semesterGpas()->createMany(
                $semesters->map(fn ($row) => ['period_id' => $row['period_id'], 'gpa' => $row['gpa']])->all()
            );
            $student->refresh();
            $newStudent = $auditLogger->snapshot($student, $fields);
            $newStudent['graduation_date'] = $student->graduation_date?->toDateString();
            if ($oldStudent !== $newStudent || $oldSemesters !== $semesters->map(fn ($row) => ['period_id' => $row['period_id'], 'gpa' => $row['gpa']])->all()) {
                $auditLogger->record('UPDATE', 'Student', $student->id, ['student' => $oldStudent, 'semester_gpas' => $oldSemesters], ['student' => $newStudent, 'semester_gpas' => $semesters->map(fn ($row) => ['period_id' => $row['period_id'], 'gpa' => $row['gpa']])->all()]);
            }
        });

        return redirect()->route('students.profile', $student->id)->with('success', 'Student updated successfully.');
    }

    /**
     * Download one student's profile as CSV: the grade list for the Grades tab,
     * otherwise the student's details and average grade per period.
     */
    public function exportProfile(Request $request, Student $student)
    {
        $grades = $request->query('tab') === 'grades';
        $filename = 'student_'.$student->nim.($grades ? '_grades' : '').'.csv';
        $ids = array_values(array_filter((array) $request->input('ids', [])));
        $search = $request->input('q');

        $callback = function () use ($student, $grades, $ids, $search) {
            $file = fopen('php://output', 'w');

            if ($grades) {
                fputcsv($file, ['Period', 'Course ID', 'Course', 'Lecturer', 'SCU', 'Assignment', 'Project', 'Mid Exam', 'Final Exam', 'Grade']);

                $this->gradesQuery($student, $search)
                    ->when($ids !== [], fn ($q) => $q->whereIn('student_grades.id', $ids))
                    ->chunk(200, function ($rows) use ($file) {
                        foreach ($rows as $row) {
                            $record = $row->courseRecord;

                            fputcsv($file, [
                                $record->period?->period_name,
                                $record->course?->course_code,
                                $record->course?->course_name,
                                $record->lecturer?->name,
                                $record->course?->sks,
                                $row->assignment_score ?? '-',
                                $row->project_score ?? '-',
                                $row->mid_exam_score ?? '-',
                                $row->final_exam_score ?? '-',
                                $row->letter_grade ?? '-',
                            ]);
                        }
                    });
            } else {
                $student->load('batch');

                fputcsv($file, ['Student ID', 'Name', 'Batch', 'Status', 'Reason', 'Graduation Date', 'Honors', 'Cumulative GPA']);
                fputcsv($file, [
                    $student->nim,
                    $student->name,
                    $student->batch?->batch_name,
                    $student->status,
                    $student->status_reason ?? '-',
                    $student->graduation_date?->toDateString() ?? '-',
                    $student->graduation_honors ?? '-',
                    $student->cumulative_gpa,
                ]);
                fputcsv($file, []);
                fputcsv($file, ['Period', 'Semester GPA']);

                foreach ($this->semesterAverages($student) as $row) {
                    fputcsv($file, [$row['label'], number_format($row['value'], 2)]);
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function gradesQuery(Student $student, ?string $search = null)
    {
        return $student->grades()
            ->with(['courseRecord.course', 'courseRecord.lecturer', 'courseRecord.period'])
            ->join('course_records', 'student_grades.course_record_id', '=', 'course_records.id')
            ->join('periods', 'course_records.period_id', '=', 'periods.id')
            ->select('student_grades.*')
            ->when(filled($search), fn ($query) => $query->where(function ($sub) use ($search) {
                $sub->whereHas('courseRecord.course', function ($cq) use ($search) {
                    $cq->where('course_name', 'like', "%{$search}%")
                        ->orWhere('course_code', 'like', "%{$search}%");
                })->orWhereHas('courseRecord.lecturer', function ($lq) use ($search) {
                    $lq->where('name', 'like', "%{$search}%");
                });
            }))
            ->orderByDesc('periods.start_date');
    }

    /**
     * The student's stored GPA per period, oldest first.
     */
    private function semesterAverages(Student $student)
    {
        return $student->semesterGpas()
            ->join('periods', 'student_semester_gpas.period_id', '=', 'periods.id')
            ->orderBy('periods.start_date')
            ->get(['periods.period_name as label', 'student_semester_gpas.gpa as value'])
            ->map(fn ($row) => ['label' => $row->label, 'value' => (float) $row->value]);
    }

    public function destroy(Student $student, AuditLogger $auditLogger, ProfilePhotoService $photos)
    {
        $photoPath = $student->photo_path;

        DB::transaction(function () use ($student, $auditLogger) {
            $fields = ['nim', 'name', 'batch_id', 'status', 'status_reason', 'graduation_date', 'graduation_honors', 'gender', 'email', 'phone_number', 'date_of_birth', 'cumulative_gpa'];
            $snapshot = $auditLogger->snapshot($student, $fields);
            $snapshot['graduation_date'] = $student->graduation_date?->toDateString();
            $auditLogger->record('DELETE', 'Student', $student->id, $snapshot, null);
            $student->delete();
        });

        $photos->delete($photoPath);

        return response()->json(null, 204);
    }
}
