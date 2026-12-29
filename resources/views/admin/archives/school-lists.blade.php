@extends('layouts.admin')

@section('title', 'Archived school lists')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">Archived school lists</h1>
        <p class="mt-1 text-sm text-navy/60">Checklists from earlier years. These lists are view only.</p>
    </div>

    <form method="GET" action="{{ route('admin.archives.school-lists.index') }}" class="mb-4 grid gap-3 ui-panel md:grid-cols-3">
        <label class="flex flex-col gap-1 text-sm">
            <span>Academic year</span>
            <select name="academic_year_id" class="ui-input">
                <option value="">All years</option>
                @foreach ($academicYears as $academicYear)
                    <option value="{{ $academicYear->id }}" @selected((string) request('academic_year_id') === (string) $academicYear->id)>{{ $academicYear->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Class</span>
            <select name="school_class_id" class="ui-input">
                <option value="">All classes</option>
                @foreach ($schoolClasses as $schoolClass)
                    <option value="{{ $schoolClass->id }}" @selected((string) request('school_class_id') === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Learner</span>
            <select name="learner_id" class="ui-input">
                <option value="">All learners</option>
                @foreach ($learnerOptions as $learnerOption)
                    <option value="{{ $learnerOption->id }}" @selected((string) request('learner_id') === (string) $learnerOption->id)>{{ $learnerOption->filterLabel() }}</option>
                @endforeach
            </select>
        </label>
        <x-student-number-filter />
        <label class="flex flex-col gap-1 text-sm">
            <span>Search</span>
            <input type="search" name="search" value="{{ $search }}" placeholder="Search learner name or student number" class="ui-input">
        </label>
        <div class="flex gap-3 md:col-span-3">
            <button type="submit" class="ui-btn-primary">Show lists</button>
            <a href="{{ route('admin.archives.school-lists.index') }}" class="ui-btn-secondary">Clear filters</a>
        </div>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Learner</th>
                    <th class="px-4 py-3 font-medium">Class</th>
                    <th class="px-4 py-3 font-medium">Year</th>
                    <th class="px-4 py-3 font-medium">Progress</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $application)
                    @php
                        $items = $application->learnerEnrolmentItems;
                        $doneCount = $items->filter(fn ($item) => $item->status?->isComplete())->count();
                    @endphp
                    <tr
                        data-row-href="{{ route('admin.archives.school-lists.show', $application) }}"
                        tabindex="0"
                        aria-label="Open school list for {{ $application->learner?->full_name }}"
                    >
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.archives.school-lists.show', $application) }}" class="ui-link">{{ $application->learner?->filterLabel() }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $application->schoolClass?->name }}</td>
                        <td class="px-4 py-3">{{ $application->academicYear?->name }}</td>
                        <td class="px-4 py-3">{{ $doneCount }} / {{ $items->count() }} done</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.archives.school-lists.show', $application) }}" class="ui-link">Open list</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-navy/60">No archived school lists found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $applications->links() }}</div>
@endsection
