@extends('layouts.admin')

@section('title', 'Learners')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Learners</h1>
            <p class="mt-1 text-base text-navy/60">Choose a child from the list, or view every learner. New children are added through an application.</p>
        </div>
    </div>

    <section class="mb-6 ui-panel">
        <h2 class="font-display text-lg font-bold">Filters</h2>
        <form method="GET" action="{{ route('admin.learners.index') }}" class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <label class="flex flex-col gap-1 text-sm">
                <span>Learner</span>
                <select name="learner_id" class="ui-input text-base">
                    <option value="">All learners</option>
                    @foreach ($learnerOptions as $learnerOption)
                        <option value="{{ $learnerOption->id }}" @selected((string) request('learner_id') === (string) $learnerOption->id)>{{ $learnerOption->filterLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <x-student-number-filter />
            <label class="flex flex-col gap-1 text-sm">
                <span>Name(s)</span>
                <input type="search" name="first_names" value="{{ request('first_names') }}" placeholder="Filter name" class="ui-input text-base" aria-label="Filter by name">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Surname</span>
                <input type="search" name="surname" value="{{ request('surname') }}" placeholder="Filter surname" class="ui-input text-base" aria-label="Filter by surname">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Date of birth</span>
                <input type="date" name="date_of_birth" value="{{ request('date_of_birth') }}" class="ui-input text-base" aria-label="Filter by date of birth">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Age</span>
                <input type="number" name="age" value="{{ request('age') }}" min="0" max="30" placeholder="Age" class="ui-input text-base" aria-label="Filter by age">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Gender</span>
                <select name="gender" class="ui-input text-base" aria-label="Filter by gender">
                    <option value="">All</option>
                    @foreach ($genders as $gender)
                        <option value="{{ $gender->value }}" @selected(request('gender') === $gender->value)>{{ $gender->getLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Class type</span>
                <select name="school_class_id" class="ui-input text-base" aria-label="Filter by class type">
                    <option value="">All classes</option>
                    @foreach ($schoolClasses as $schoolClass)
                        <option value="{{ $schoolClass->id }}" @selected((string) request('school_class_id') === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
                    @endforeach
                </select>
            </label>

            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="direction" value="{{ $direction }}">

            <div class="flex flex-wrap items-end gap-3">
                <button type="submit" class="ui-btn-secondary text-base">Search</button>
                <button type="submit" name="export" value="1" class="ui-btn-secondary text-base">Download CSV</button>
                <a href="{{ route('admin.learners.index') }}" class="ui-btn-secondary text-base">Clear</a>
            </div>
        </form>
    </section>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.learners.index" column="student_number" label="Student number" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.learners.index" column="first_names" label="Name(s)" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.learners.index" column="surname" label="Surname" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.learners.index" column="date_of_birth" label="Date of birth" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.learners.index" column="age" label="Age" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.learners.index" column="gender" label="Gender" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.learners.index" column="class_type" label="Class type" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($learners as $learner)
                    <tr
                        data-row-href="{{ route('admin.learners.show', $learner) }}"
                        tabindex="0"
                        aria-label="Open {{ $learner->full_name }}"
                    >
                        <td class="px-4 py-3">{{ $learner->student_number ?: '-' }}</td>
                        <td class="px-4 py-3"><a href="{{ route('admin.learners.show', $learner) }}" class="ui-link">{{ $learner->first_names }}</a></td>
                        <td class="px-4 py-3">{{ $learner->surname }}</td>
                        <td class="px-4 py-3">{{ $learner->date_of_birth?->format('M j, Y') }}</td>
                        <td class="px-4 py-3">{{ $learner->age ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $learner->gender?->getLabel() }}</td>
                        <td class="px-4 py-3">{{ $learner->currentApplication()?->schoolClass?->name ?: '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.learners.edit', $learner) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-navy/60">No learners found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $learners->links() }}</div>
@endsection
