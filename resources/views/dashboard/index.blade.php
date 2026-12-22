@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-6">
        <x-ui.page-header title="Dashboard" subtitle="Overview of PPTI students, lecturers, course records, and recent activity" divider />

        {{-- Row 1: KPI Summary Cards --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('students.index') }}" class="group block rounded-ui border border-border bg-surface p-5 transition-colors hover:border-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-caption uppercase tracking-wide text-muted">Total Students</p>
                        <p class="mt-2 text-2xl font-bold text-text">{{ number_format($studentStats['total']) }}</p>
                    </div>
                    <span class="grid size-10 shrink-0 place-items-center rounded-ui bg-primary/10 text-primary">
                        <x-ui.icon name="person" class="size-5" />
                    </span>
                </div>
                <p class="mt-3 text-body text-muted">
                    <span class="font-medium text-text">{{ $studentStats['active'] }}</span> Active &bull;
                    <span class="font-medium text-text">{{ $studentStats['graduated'] }}</span> Graduated
                </p>
            </a>

            <a href="{{ route('students.index', ['status' => ['Active'], 'gpa_max' => '2.99']) }}" class="group block rounded-ui border border-border bg-surface p-5 transition-colors hover:border-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-caption uppercase tracking-wide text-muted">Academic Evaluation</p>
                        <p class="mt-2 text-2xl font-bold text-text">{{ number_format($studentStats['evaluation']) }}</p>
                    </div>
                    <span class="grid size-10 shrink-0 place-items-center rounded-ui bg-accent/15 text-accent-text">
                        <x-ui.icon name="warning" class="size-5" />
                    </span>
                </div>
                <p class="mt-3 text-body text-muted">
                    Active students with GPA &lt; 3.00
                </p>
            </a>

            <a href="{{ route('lecturers.index') }}" class="group block rounded-ui border border-border bg-surface p-5 transition-colors hover:border-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-caption uppercase tracking-wide text-muted">Total Lecturers</p>
                        <p class="mt-2 text-2xl font-bold text-text">{{ number_format($lecturerStats['total']) }}</p>
                    </div>
                    <span class="grid size-10 shrink-0 place-items-center rounded-ui bg-navy/10 text-navy">
                        <x-ui.icon name="badge" class="size-5" />
                    </span>
                </div>
                <p class="mt-3 text-body text-muted">
                    <span class="font-medium text-text">{{ $lecturerStats['active'] }}</span> Active &bull;
                    <span class="font-medium text-text">{{ $lecturerStats['inactive'] }}</span> Inactive
                </p>
            </a>

            <a href="{{ route('course-records.index') }}" class="group block rounded-ui border border-border bg-surface p-5 transition-colors hover:border-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-caption uppercase tracking-wide text-muted">Course Records</p>
                        <p class="mt-2 text-2xl font-bold text-text">{{ number_format($academicStats['course_records']) }}</p>
                    </div>
                    <span class="grid size-10 shrink-0 place-items-center rounded-ui bg-primary/10 text-primary">
                        <x-ui.icon name="school" class="size-5" />
                    </span>
                </div>
                <p class="mt-3 text-body text-muted">
                    <span class="font-medium text-text">{{ $academicStats['courses'] }}</span> Courses &bull;
                    Avg TLE <span class="font-medium text-text">{{ $academicStats['avg_tle'] !== null ? number_format($academicStats['avg_tle'], 2) : '-' }}</span>
                </p>
            </a>
        </div>

        {{-- Row 2: Student Status Donut + Graduation Honors --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Student Status" icon="groups">
                @if ($studentStats['total'] === 0)
                    <x-ui.empty-state title="No student data yet" description="Student status distribution will appear here once students are added." icon="person" />
                @else
                    @php
                        $radius = 60;
                        $circumference = 2 * pi() * $radius;
                        $offset = 0;
                    @endphp
                    <div class="flex flex-col items-center gap-6 sm:flex-row">
                        <div class="relative shrink-0">
                            <svg viewBox="0 0 160 160" class="size-44 -rotate-90" role="img" aria-label="Student status distribution chart">
                                <circle cx="80" cy="80" r="{{ $radius }}" fill="none" stroke="#e2e8f0" stroke-width="20" />
                                @foreach ($statusSegments as $seg)
                                    @if ($seg['count'] > 0)
                                        @php
                                            $dash = ($seg['count'] / $studentStats['total']) * $circumference;
                                            $currentOffset = $offset;
                                            $offset += $dash;
                                        @endphp
                                        <circle cx="80" cy="80" r="{{ $radius }}" fill="none"
                                                stroke="{{ $seg['color'] }}"
                                                stroke-width="20"
                                                stroke-dasharray="{{ number_format($dash, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                                stroke-dashoffset="{{ number_format(-$currentOffset, 2, '.', '') }}" />
                                    @endif
                                @endforeach
                            </svg>
                            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                                <span class="text-2xl font-bold text-text">{{ number_format($studentStats['total']) }}</span>
                                <span class="text-caption uppercase tracking-wide text-muted">Students</span>
                            </div>
                        </div>

                        <div class="w-full flex-1 space-y-2.5">
                            @foreach ($statusSegments as $seg)
                                <a href="{{ $seg['href'] }}" class="flex items-center justify-between rounded-ui px-3 py-2 transition-colors hover:bg-page">
                                    <span class="flex items-center gap-2.5 text-body font-medium text-text">
                                        <span class="size-3 rounded-full" style="background-color: {{ $seg['color'] }}"></span>
                                        {{ $seg['label'] }}
                                    </span>
                                    <span class="text-body text-muted">
                                        <strong class="font-semibold text-text">{{ number_format($seg['count']) }}</strong>
                                        ({{ number_format($seg['pct'], 1) }}%)
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Graduation Honors & GPA" icon="assignment">
                <x-slot:actions>
                    <span class="text-body text-muted">Avg GPA:</span>
                    <span class="font-semibold text-text">{{ $studentStats['avg_gpa'] !== null ? number_format($studentStats['avg_gpa'], 2) : '-' }}</span>
                </x-slot:actions>

                @if ($studentStats['graduated'] === 0)
                    <x-ui.empty-state title="No graduated students yet" description="Honors distribution will appear once students graduate." icon="school" />
                @else
                    <div class="space-y-4">
                        @foreach ($honorsBreakdown as $item)
                            @php
                                $pct = round(($item['count'] / $studentStats['graduated']) * 100, 1);
                            @endphp
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-body">
                                    <span class="font-medium text-text">{{ $item['label'] }}</span>
                                    <span class="text-muted">
                                        <strong class="font-semibold text-text">{{ number_format($item['count']) }}</strong>
                                        ({{ number_format($pct, 1) }}%)
                                    </span>
                                </div>
                                <div class="h-3 w-full overflow-hidden rounded-full bg-subtle">
                                    <div class="h-full rounded-full {{ $item['color'] }}" style="width: {{ min(100, max(0, $pct)) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-4 text-caption text-muted">
                        Based on {{ number_format($studentStats['graduated']) }} graduated student{{ $studentStats['graduated'] === 1 ? '' : 's' }}.
                    </p>
                @endif
            </x-ui.card>
        </div>

        {{-- Row 3: Students per Batch + Average TLE per Period --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Students per Batch" icon="work">
                <x-slot:actions>
                    @if ($totalBatchesCount > 12)
                        <span class="text-caption text-muted">Latest 12 of {{ $totalBatchesCount }} batches</span>
                    @else
                        <span class="text-caption text-muted">{{ $totalBatchesCount }} {{ $totalBatchesCount === 1 ? 'batch' : 'batches' }}</span>
                    @endif
                </x-slot:actions>

                @if ($batchChartItems === [])
                    <x-ui.empty-state title="No batches yet" description="Batch enrollment counts will appear here." icon="work" />
                @else
                    <div class="flex h-56 items-end gap-2 pt-4">
                        @foreach ($batchChartItems as $item)
                            @php
                                $heightPct = $maxBatchCount > 0 ? max(6, round(($item['count'] / $maxBatchCount) * 100)) : 6;
                            @endphp
                            <a href="{{ $item['href'] }}"
                               title="{{ $item['label'] }}: {{ $item['count'] }} students"
                               class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1.5">
                                <span class="text-caption font-semibold text-muted group-hover:text-primary">{{ $item['count'] }}</span>
                                <div class="flex w-full flex-1 items-end">
                                    <div class="w-full rounded-t bg-primary transition-colors group-hover:bg-navy" style="height: {{ $heightPct }}%"></div>
                                </div>
                                <span class="truncate text-caption text-muted group-hover:text-text">{{ $item['short'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Average TLE by Period" icon="date_range">
                <x-slot:actions>
                    <span class="text-caption text-muted">Scale 0.00 – 4.00</span>
                </x-slot:actions>

                @if ($tleByPeriod === [])
                    <x-ui.empty-state title="No TLE records yet" description="Average TLE per period will appear once lecturer performance scores are recorded." icon="date_range" />
                @else
                    <x-ui.bar-chart :items="$tleByPeriod" :max="4" />
                @endif
            </x-ui.card>
        </div>

        {{-- Row 4: Recent Audit Activity --}}
        <x-ui.card title="Recent Activity" icon="history">
            <x-slot:actions>
                <a href="{{ route('audit-logs.index') }}" class="text-body font-medium text-link hover:underline">View all</a>
            </x-slot:actions>

            @if ($recentLogs->isEmpty())
                <x-ui.empty-state title="No activity yet" description="Admin actions will appear here automatically." icon="history" />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-body">
                        <thead>
                            <tr class="border-b border-border text-caption uppercase tracking-wide text-muted">
                                <th class="px-3 py-2 font-normal">Time</th>
                                <th class="px-3 py-2 font-normal">Admin</th>
                                <th class="px-3 py-2 font-normal">Action</th>
                                <th class="px-3 py-2 font-normal">Target</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($recentLogs as $log)
                                @php
                                    $actionBadge = match (strtoupper((string) $log->action_type)) {
                                        'CREATE' => 'success',
                                        'UPDATE', 'UPDATE_PHOTO' => 'primary',
                                        'DELETE', 'DELETE_PHOTO' => 'danger',
                                        default => 'muted',
                                    };
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-muted">{{ $log->created_at?->format('d M Y, H:i') ?? '-' }}</td>
                                    <td class="px-3 py-2.5 font-medium text-text">{{ $log->admin?->displayName() ?? 'System' }}</td>
                                    <td class="px-3 py-2.5">
                                        <x-ui.badge :color="$actionBadge">{{ $log->action_type }}</x-ui.badge>
                                    </td>
                                    <td class="px-3 py-2.5 text-text">
                                        {{ $log->target_entity }}@if ($log->target_id) #{{ $log->target_id }}@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </div>
@endsection
