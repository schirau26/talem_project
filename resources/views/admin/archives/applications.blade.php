@extends('layouts.admin')

@section('title', 'Archived applications')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">Archived applications</h1>
        <p class="mt-1 text-base text-navy/60">Last year’s applications, kept for viewing after a child re-registers.</p>
    </div>

    <section class="mb-6 ui-panel">
        <h2 class="font-display text-lg font-bold">Filters</h2>
        <form method="GET" action="{{ route('admin.archives.applications.index') }}" class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <label class="flex flex-col gap-1 text-sm">
                <span>Learner</span>
                <select name="learner_id" class="ui-input text-base" aria-label="Filter by learner">
                    <option value="">All learners</option>
                    @foreach ($learnerOptions as $learnerOption)
                        <option value="{{ $learnerOption->id }}" @selected((string) request('learner_id') === (string) $learnerOption->id)>{{ $learnerOption->filterLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <x-student-number-filter />
            <label class="flex flex-col gap-1 text-sm">
                <span>Application number</span>
                <input type="search" name="application_number" value="{{ request('application_number') }}" placeholder="Filter number" class="ui-input text-base" aria-label="Filter by application number">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Class</span>
                <select name="school_class_id" class="ui-input text-base" aria-label="Filter by class">
                    <option value="">All classes</option>
                    @foreach ($schoolClasses as $schoolClass)
                        <option value="{{ $schoolClass->id }}" @selected((string) request('school_class_id') === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Year</span>
                <select name="academic_year_id" class="ui-input text-base" aria-label="Filter by year">
                    <option value="">All years</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}" @selected((string) request('academic_year_id') === (string) $academicYear->id)>{{ $academicYear->name }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex flex-wrap items-end gap-3">
                <button type="submit" class="ui-btn-secondary text-base">Search</button>
                <a href="{{ route('admin.archives.applications.index') }}" class="ui-btn-secondary text-base">Clear</a>
            </div>
        </form>
    </section>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Application number</th>
                    <th class="px-4 py-3 font-medium">Learner</th>
                    <th class="px-4 py-3 font-medium">Class</th>
                    <th class="px-4 py-3 font-medium">Year</th>
                    <th class="px-4 py-3 font-medium">Archived</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $application)
                    <tr
                        data-row-href="{{ route('admin.archives.applications.show', $application) }}"
                        tabindex="0"
                        aria-label="Open {{ $application->application_number }}"
                    >
                        <td class="px-4 py-3"><a href="{{ route('admin.archives.applications.show', $application) }}" class="ui-link">{{ $application->application_number }}</a></td>
                        <td class="px-4 py-3">{{ $application->learner?->filterLabel() }}</td>
                        <td class="px-4 py-3">{{ $application->schoolClass?->name }}</td>
                        <td class="px-4 py-3">{{ $application->academicYear?->name }}</td>
                        <td class="px-4 py-3">{{ $application->archived_at?->format('M j, Y') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-navy/60">No archived applications found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $applications->links() }}</div>
@endsection
