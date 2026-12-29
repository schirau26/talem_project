@extends('layouts.admin')

@section('title', 'Fee schedules')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Fee schedules</h1>
            <p class="mt-1 text-sm text-navy/60">Due day used when invoices are created for each academic year.</p>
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
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <button type="submit" class="ui-btn-secondary">Filter</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.fee-schedules.index" column="year" label="Year" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.fee-schedules.index" column="due_day" label="Due day" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($feeSchedules as $feeSchedule)
                    <tr
                        data-row-href="{{ route('admin.fee-schedules.show', $feeSchedule) }}"
                        tabindex="0"
                        aria-label="Open fee schedule for {{ $feeSchedule->academicYear?->name }}"
                    >
                        <td class="px-4 py-3"><a href="{{ route('admin.fee-schedules.show', $feeSchedule) }}" class="ui-link">{{ $feeSchedule->academicYear?->name }}</a></td>
                        <td class="px-4 py-3">{{ $feeSchedule->due_day }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.fee-schedules.edit', $feeSchedule) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-8 text-center text-navy/60">No fee schedules found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $feeSchedules->links() }}</div>
@endsection
