@extends('layouts.admin')

@section('title', 'School list')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">School list</h1>
        <p class="mt-1 text-sm text-navy/60">Track paid fees and received items for each enrolled child. Incomplete lists are shown first.</p>
    </div>

    <form method="GET" action="{{ route('admin.school-lists.index') }}" class="mb-4 grid gap-3 ui-panel md:grid-cols-3">
        <label class="flex flex-col gap-1 text-sm">
            <span>Academic year</span>
            <select name="academic_year_id" class="ui-input">
                <option value="">All years</option>
                @foreach ($academicYears as $academicYear)
                    <option value="{{ $academicYear->id }}" @selected((string) ($filters['academic_year_id'] ?? '') === (string) $academicYear->id)>{{ $academicYear->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Class</span>
            <select name="school_class_id" class="ui-input">
                <option value="">All classes</option>
                @foreach ($schoolClasses as $schoolClass)
                    <option value="{{ $schoolClass->id }}" @selected((string) ($filters['school_class_id'] ?? '') === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Learner</span>
            <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search learner name or student number" class="ui-input">
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Completion</span>
            <select name="completion" class="ui-input">
                <option value="incomplete" @selected($filters['completion'] === 'incomplete')>Incomplete lists</option>
                <option value="complete" @selected($filters['completion'] === 'complete')>Completed lists</option>
                <option value="all" @selected($filters['completion'] === 'all')>All lists</option>
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Missing</span>
            <select name="missing" class="ui-input">
                <option value="">Any missing item</option>
                <option value="paid" @selected($filters['missing'] === 'paid')>Unpaid money items</option>
                <option value="received" @selected($filters['missing'] === 'received')>Unreceived items</option>
                <option value="toiletries" @selected($filters['missing'] === 'toiletries')>Missing toiletries</option>
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Toiletries term</span>
            <select name="term_number" class="ui-input">
                <option value="">Any term</option>
                <option value="1" @selected((string) ($filters['term_number'] ?? '') === '1')>Term 1</option>
                <option value="2" @selected((string) ($filters['term_number'] ?? '') === '2')>Term 2</option>
                <option value="3" @selected((string) ($filters['term_number'] ?? '') === '3')>Term 3</option>
            </select>
        </label>
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <div class="flex gap-3 md:col-span-3">
            <button type="submit" class="ui-btn-primary">Show lists</button>
        </div>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.school-lists.index" column="learner" label="Learner" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.school-lists.index" column="school_class" label="Class" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.school-lists.index" column="academic_year" label="Year" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.school-lists.index" column="progress" label="Progress" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.school-lists.index" column="outstanding" label="Still outstanding" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $application)
                    @php
                        $items = $application->learnerEnrolmentItems;
                        $doneCount = $items->filter(fn ($item) => $item->status?->isComplete())->count();
                        $missingItems = $items->filter(fn ($item) => $item->isOutstanding())->map(fn ($item) => $item->enrolmentItem?->name)->filter();
                    @endphp
                    <tr
                        data-row-href="{{ route('admin.school-lists.show', $application) }}"
                        tabindex="0"
                        aria-label="Open school list for {{ $application->learner?->full_name }}"
                    >
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.school-lists.show', $application) }}" class="ui-link">{{ $application->learner?->filterLabel() }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $application->schoolClass?->name }}</td>
                        <td class="px-4 py-3">{{ $application->academicYear?->name }}</td>
                        <td class="px-4 py-3">{{ $doneCount }} / {{ $items->count() }} done</td>
                        <td class="px-4 py-3">{{ $missingItems->isEmpty() ? 'None' : $missingItems->take(3)->implode(', ').($missingItems->count() > 3 ? '…' : '') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.school-lists.show', $application) }}" class="ui-link">Open list</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-navy/60">No school lists match these filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $applications->links() }}</div>
@endsection
