@extends('layouts.admin')

@section('title', 'Academic years')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Academic years</h1>
            <p class="mt-1 text-sm text-navy/60">Years used by applications, fee schedules, invoices, and class teachers.</p>
        </div>
        <a href="{{ route('admin.academic-years.create') }}" class="ui-btn-primary">New academic year</a>
    </div>

    <form method="GET" action="{{ route('admin.academic-years.index') }}" class="mb-4 flex gap-3">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search year name" class="w-full max-w-md ui-input">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <button type="submit" class="ui-btn-secondary">Search</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.academic-years.index" column="name" label="Name" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.academic-years.index" column="starts_on" label="Starts on" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.academic-years.index" column="ends_on" label="Ends on" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.academic-years.index" column="is_current" label="Current" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($academicYears as $academicYear)
                    <tr
                        data-row-href="{{ route('admin.academic-years.show', $academicYear) }}"
                        tabindex="0"
                        aria-label="Open academic year {{ $academicYear->name }}"
                    >
                        <td class="px-4 py-3"><a href="{{ route('admin.academic-years.show', $academicYear) }}" class="ui-link">{{ $academicYear->name }}</a></td>
                        <td class="px-4 py-3">{{ $academicYear->starts_on?->format('M j, Y') ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $academicYear->ends_on?->format('M j, Y') ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $academicYear->is_current ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.academic-years.edit', $academicYear) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-navy/60">No academic years found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $academicYears->links() }}</div>
@endsection
