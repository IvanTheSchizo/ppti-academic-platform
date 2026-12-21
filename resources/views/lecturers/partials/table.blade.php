@php
    $statusColors = ['Active' => 'success', 'Inactive' => 'danger'];
@endphp

<x-ui.table id="lecturer-table" :headings="[
    ['label' => 'PPTI Batch', 'key' => 'batch'],
    ['label' => 'BINUS Batch', 'sortable' => false],
    ['label' => 'Lecturer Code', 'key' => 'lecturer_code'],
    ['label' => 'Name', 'key' => 'name'],
    ['label' => 'Email', 'key' => 'email_binus_edu'],
    ['label' => 'Status', 'key' => 'status'],
]">
    @forelse ($lecturers as $lecturer)
        <tr data-row-href="{{ route('lecturers.profile', $lecturer->id) }}" class="cursor-pointer">
            <td>{{ $lecturer->row_batch_name ?? '-' }}</td>
            <td>{{ $lecturer->row_binus_batch_code ?? '-' }}</td>
            <td>{{ $lecturer->lecturer_code }}</td>
            <td>{{ $lecturer->name }}</td>
            <td>{{ $lecturer->email_binus_edu }}</td>
            <td><x-ui.badge :color="$statusColors[$lecturer->status] ?? 'muted'">{{ $lecturer->status }}</x-ui.badge></td>
        </tr>
    @empty
        <tr>
            <td colspan="6">
                <x-ui.empty-state title="No lecturers found" description="Try changing the search or filters." icon="search" />
            </td>
        </tr>
    @endforelse

    <x-slot:footer>
        <x-ui.pagination :paginator="$lecturers" />
    </x-slot:footer>
</x-ui.table>
