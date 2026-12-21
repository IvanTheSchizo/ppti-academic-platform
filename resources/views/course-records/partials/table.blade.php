<x-ui.table :headings="[
    ['label' => 'Record Code', 'key' => 'record_code'],
    ['label' => 'Period', 'key' => 'period'],
    ['label' => 'Course ID', 'key' => 'course_id'],
    ['label' => 'PPTI Batch', 'key' => 'batch'],
    ['label' => 'BINUS Batch', 'sortable' => false],
    ['label' => 'Lecturer Code', 'key' => 'lecturer_code'],
    ['label' => 'Students', 'key' => 'students'],
]">
    @forelse ($courseRecords as $record)
        <tr data-row-href="{{ route('course-records.show', $record->id) }}" class="cursor-pointer">
            <td>{{ $record->record_code }}</td>
            <td>{{ $record->period }}</td>
            <td>{{ $record->course_id }}</td>
            <td>{{ $record->batch }}</td>
            <td>{{ $record->binus_batch }}</td>
            <td>{{ $record->lecturer_code }}</td>
            <td>{{ $record->students_count }}</td>
        </tr>
    @empty
        <tr>
            <td colspan="7">
                <x-ui.empty-state title="No course records found" description="Try changing the search or filters." icon="search" />
            </td>
        </tr>
    @endforelse

    <x-slot:footer>
        <x-ui.pagination :paginator="$courseRecords" />
    </x-slot:footer>
</x-ui.table>