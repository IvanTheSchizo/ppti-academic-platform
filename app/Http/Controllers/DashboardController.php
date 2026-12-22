<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Course;
use App\Models\CourseRecord;
use App\Models\Lecturer;
use App\Models\LecturerPerformance;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Student counts by status + Academic Evaluation (Active with GPA < 3.00)
        $statusCounts = Student::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalStudents = (int) $statusCounts->sum();
        $activeStudents = (int) ($statusCounts['Active'] ?? 0);
        $graduatedStudents = (int) ($statusCounts['Graduated'] ?? 0);
        $onLeaveStudents = (int) ($statusCounts['On Leave'] ?? 0);
        $dropoutStudents = (int) ($statusCounts['Dropout'] ?? 0);

        $evaluationStudents = Student::query()
            ->where('status', 'Active')
            ->where('cumulative_gpa', '<', 3.00)
            ->count();

        $avgGpa = Student::query()->avg('cumulative_gpa');

        $studentStats = [
            'total' => $totalStudents,
            'active' => $activeStudents,
            'graduated' => $graduatedStudents,
            'on_leave' => $onLeaveStudents,
            'dropout' => $dropoutStudents,
            'evaluation' => $evaluationStudents,
            'avg_gpa' => $avgGpa !== null ? round((float) $avgGpa, 2) : null,
        ];

        // 2. Lecturer counts
        $lecturerStatusCounts = Lecturer::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $lecturerStats = [
            'total' => (int) $lecturerStatusCounts->sum(),
            'active' => (int) ($lecturerStatusCounts['Active'] ?? 0),
            'inactive' => (int) ($lecturerStatusCounts['Inactive'] ?? 0),
        ];

        // 3. Academic summary (courses, course records, batches, avg TLE)
        $avgTle = LecturerPerformance::query()->avg('ikadq');
        $academicStats = [
            'courses' => Course::count(),
            'course_records' => CourseRecord::count(),
            'batches' => Batch::count(),
            'avg_tle' => $avgTle !== null ? round((float) $avgTle, 2) : null,
        ];

        // 4. Student status donut segments
        $statusSegments = [
            [
                'label' => 'Active',
                'count' => $activeStudents,
                'pct' => $totalStudents > 0 ? round($activeStudents / $totalStudents * 100, 1) : 0,
                'color' => '#16a34a',
                'badge' => 'success',
                'href' => route('students.index', ['status' => ['Active']]),
            ],
            [
                'label' => 'Graduated',
                'count' => $graduatedStudents,
                'pct' => $totalStudents > 0 ? round($graduatedStudents / $totalStudents * 100, 1) : 0,
                'color' => '#0097da',
                'badge' => 'primary',
                'href' => route('students.index', ['status' => ['Graduated']]),
            ],
            [
                'label' => 'On Leave',
                'count' => $onLeaveStudents,
                'pct' => $totalStudents > 0 ? round($onLeaveStudents / $totalStudents * 100, 1) : 0,
                'color' => '#f7941d',
                'badge' => 'warning',
                'href' => route('students.index', ['status' => ['On Leave']]),
            ],
            [
                'label' => 'Dropout',
                'count' => $dropoutStudents,
                'pct' => $totalStudents > 0 ? round($dropoutStudents / $totalStudents * 100, 1) : 0,
                'color' => '#dc2626',
                'badge' => 'danger',
                'href' => route('students.index', ['status' => ['Dropout']]),
            ],
        ];

        // 5. Graduation honors breakdown among graduated students
        $honorCounts = Student::query()
            ->where('status', 'Graduated')
            ->select('graduation_honors', DB::raw('COUNT(*) as total'))
            ->groupBy('graduation_honors')
            ->pluck('total', 'graduation_honors');

        $honorsBreakdown = [
            ['label' => 'Summa Cum Laude', 'count' => (int) ($honorCounts['Summa Cum Laude'] ?? 0), 'color' => 'bg-navy'],
            ['label' => 'Magna Cum Laude', 'count' => (int) ($honorCounts['Magna Cum Laude'] ?? 0), 'color' => 'bg-primary'],
            ['label' => 'Cum Laude', 'count' => (int) ($honorCounts['Cum Laude'] ?? 0), 'color' => 'bg-accent'],
            ['label' => 'Without Honors', 'count' => (int) ($honorCounts[''] ?? 0) + (int) ($honorCounts[null] ?? 0), 'color' => 'bg-muted/50'],
        ];

        // 6. Students per batch (all batches sorted naturally, stacked by status)
        $allBatches = Batch::query()
            ->withCount([
                'students',
                'students as active_count' => fn ($q) => $q->where('status', 'Active'),
                'students as graduated_count' => fn ($q) => $q->where('status', 'Graduated'),
                'students as other_count' => fn ($q) => $q->whereNotIn('status', ['Active', 'Graduated']),
            ])
            ->get()
            ->sortBy(fn (Batch $batch) => (int) preg_replace('/\D/', '', $batch->batch_name), SORT_NUMERIC)
            ->values();

        $totalBatchesCount = $allBatches->count();
        $batchChartItems = $allBatches->map(fn (Batch $batch) => [
            'label' => $batch->batch_name,
            'short' => preg_replace('/^PPTI\s*/i', '', $batch->batch_name) ?: $batch->batch_name,
            'count' => $batch->students_count,
            'active' => $batch->active_count,
            'graduated' => $batch->graduated_count,
            'other' => $batch->other_count,
            'href' => route('students.index', ['batch' => [$batch->batch_name]]),
        ])->all();
        $maxBatchCount = max(1, (int) collect($batchChartItems)->max('count'));

        // 7. GPA Distribution Histogram
        $gpaBins = [
            ['label' => '< 2.50', 'min' => 0.00, 'max' => 2.49, 'color' => 'bg-danger/80', 'query' => ['gpa_max' => '2.49']],
            ['label' => '2.50 – 2.99', 'min' => 2.50, 'max' => 2.99, 'color' => 'bg-accent', 'query' => ['gpa_min' => '2.50', 'gpa_max' => '2.99']],
            ['label' => '3.00 – 3.49', 'min' => 3.00, 'max' => 3.49, 'color' => 'bg-primary/70', 'query' => ['gpa_min' => '3.00', 'gpa_max' => '3.49']],
            ['label' => '3.50 – 3.74', 'min' => 3.50, 'max' => 3.74, 'color' => 'bg-primary', 'query' => ['gpa_min' => '3.50', 'gpa_max' => '3.74']],
            ['label' => '3.75 – 4.00', 'min' => 3.75, 'max' => 4.00, 'color' => 'bg-navy', 'query' => ['gpa_min' => '3.75', 'gpa_max' => '4.00']],
        ];

        $gpaValues = Student::query()->pluck('cumulative_gpa')->map(fn ($v) => (float) $v);
        $gpaHistogram = array_map(function (array $bin) use ($gpaValues) {
            $count = $gpaValues->filter(fn (float $gpa) => $gpa >= $bin['min'] && $gpa <= $bin['max'])->count();

            return [
                'label' => $bin['label'],
                'count' => $count,
                'color' => $bin['color'],
                'href' => route('students.index', $bin['query']),
            ];
        }, $gpaBins);
        $maxGpaBinCount = max(1, (int) collect($gpaHistogram)->max('count'));

        // 8. Average TLE per period (latest 8 periods with performance records)
        $tleByPeriod = DB::table('lecturer_performances')
            ->join('course_records', 'lecturer_performances.course_record_id', '=', 'course_records.id')
            ->join('periods', 'course_records.period_id', '=', 'periods.id')
            ->select(
                'periods.id',
                'periods.period_name',
                'periods.start_date',
                DB::raw('AVG(lecturer_performances.ikadq) as avg_tle')
            )
            ->groupBy('periods.id', 'periods.period_name', 'periods.start_date')
            ->orderBy('periods.start_date')
            ->get()
            ->slice(-8)
            ->values()
            ->map(function ($row) {
                $short = preg_match('/Semester\s+(\d+)\s*-\s*(\d{4})/i', $row->period_name, $m)
                    ? "S{$m[1]} '".substr($m[2], -2)
                    : $row->period_name;

                return [
                    'label' => $row->period_name,
                    'short' => $short,
                    'value' => round((float) $row->avg_tle, 2),
                ];
            })
            ->all();

        // 9. Recent audit activity
        $recentLogs = AuditLog::with('admin')
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('dashboard.index', compact(
            'studentStats',
            'lecturerStats',
            'academicStats',
            'statusSegments',
            'honorsBreakdown',
            'batchChartItems',
            'maxBatchCount',
            'totalBatchesCount',
            'gpaHistogram',
            'maxGpaBinCount',
            'tleByPeriod',
            'recentLogs'
        ));
    }
}
