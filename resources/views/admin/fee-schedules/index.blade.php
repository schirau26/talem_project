@extends('layouts.admin')

@section('title', 'Fee schedules')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Fee schedules</h1>
            <p class="mt-1 text-sm text-navy/60">Default prices used when a family chooses monthly or full-term fees.</p>
        </div>
        <a href="{{ route('admin.fee-schedules.create') }}" class="ui-btn-primary">New fee schedule</a>
    </div>

    <form method="GET" action="{{ route('admin.fee-schedules.index') }}" class="mb-4 flex gap-3">
        <select name="academic_year_id" class="ui-input">
            <option value="">All years</option>
            @foreach ($academicYears as $academicYear)
                <option value="{{ $academicYear->id }}" @selected((string) request('academic_year_id') === (string) $academicYear->id)>{{ $academicYear->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="ui-btn-secondary">Filter</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Year</th>
                    <th class="px-4 py-3 font-medium">Class</th>
                    <th class="px-4 py-3 font-medium">Payment method</th>
                    <th class="px-4 py-3 font-medium">Amount</th>
                    <th class="px-4 py-3 font-medium">Due day</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($feeSchedules as $feeSchedule)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.fee-schedules.show', $feeSchedule) }}" class="ui-link">{{ $feeSchedule->academicYear?->name }}</a></td>
                        <td class="px-4 py-3">{{ $feeSchedule->schoolClass?->name ?? 'All classes' }}</td>
                        <td class="px-4 py-3">{{ $feeSchedule->payment_method?->getLabel() }}</td>
                        <td class="px-4 py-3">N$ {{ $feeSchedule->amount }}</td>
                        <td class="px-4 py-3">{{ $feeSchedule->due_day ?: '-' }}</td>
                        <td class="px-4 py-3">
                            <x-status-badge :tone="$feeSchedule->is_active ? 'green' : 'slate'">{{ $feeSchedule->is_active ? 'Active' : 'Inactive' }}</x-status-badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.fee-schedules.edit', $feeSchedule) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-navy/60">No fee schedules found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $feeSchedules->links() }}</div>
@endsection
