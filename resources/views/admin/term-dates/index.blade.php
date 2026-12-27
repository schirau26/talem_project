@extends('layouts.admin')

@section('title', 'Term dates')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Term dates</h1>
            <p class="mt-1 text-sm text-navy/60">Term start and end dates used when generating class registers.</p>
        </div>
        <a href="{{ route('admin.term-dates.create') }}" class="ui-btn-primary">New term dates</a>
    </div>

    <form method="GET" action="{{ route('admin.term-dates.index') }}" class="mb-4 flex gap-3">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search term or year" class="w-full max-w-md ui-input">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <button type="submit" class="ui-btn-secondary">Search</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.term-dates.index" column="name" label="Name" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium">Academic year</th>
                    <x-table-sort-header route-name="admin.term-dates.index" column="starts_on" label="Starts on" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.term-dates.index" column="ends_on" label="Ends on" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($termDates as $termDate)
                    <tr
                        data-row-href="{{ route('admin.term-dates.show', $termDate) }}"
                        tabindex="0"
                        aria-label="Open {{ $termDate->name }}"
                    >
                        <td class="px-4 py-3"><a href="{{ route('admin.term-dates.show', $termDate) }}" class="ui-link">{{ $termDate->name }}</a></td>
                        <td class="px-4 py-3">{{ $termDate->academicYear?->name ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $termDate->starts_on?->format('M j, Y') ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $termDate->ends_on?->format('M j, Y') ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.term-dates.edit', $termDate) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-navy/60">No term dates found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $termDates->links() }}</div>
@endsection
