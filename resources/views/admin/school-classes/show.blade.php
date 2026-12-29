@extends('layouts.admin')

@section('title', $schoolClass->name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $schoolClass->name }}</h1>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.school-classes.index') }}" class="ui-btn-secondary">Back to school classes</a>
            <a href="{{ route('admin.school-classes.edit', $schoolClass) }}" class="ui-btn-primary">Edit</a>
            <form method="POST" action="{{ route('admin.school-classes.destroy', $schoolClass) }}" data-confirm="Delete this school class?">
                @csrf
                @method('DELETE')
                <button type="submit" class="ui-btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <section class="ui-panel">
        <dl class="grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">Sort order</dt><dd class="mt-1">{{ $schoolClass->sort_order }}</dd></div>
        </dl>
    </section>

    <section class="mt-6 ui-panel">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="font-display text-lg font-bold">Teachers</h2>
                <p class="mt-1 text-sm text-navy/60">Assign one or more teachers to this class for an academic year.</p>
            </div>
            <form method="GET" action="{{ route('admin.school-classes.show', $schoolClass) }}" class="flex gap-3">
                <label class="flex flex-col gap-1 text-sm">
                    <span>Academic year</span>
                    <select name="academic_year_id" class="ui-input" onchange="this.form.submit()">
                        @foreach ($academicYears as $academicYear)
                            <option value="{{ $academicYear->id }}" @selected($selectedYear?->id === $academicYear->id)>{{ $academicYear->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="ui-btn-secondary self-end">Show year</button>
            </form>
        </div>

        @if ($selectedYear)
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 font-medium">Teacher</th>
                            <th class="px-4 py-3 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($assignedTeachers as $teacher)
                            <tr
                                data-row-href="{{ route('admin.teachers.show', $teacher) }}"
                                tabindex="0"
                                aria-label="Open {{ $teacher->full_name }}"
                            >
                                <td class="px-4 py-3"><a href="{{ route('admin.teachers.show', $teacher) }}" class="ui-link">{{ $teacher->full_name }}</a></td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.school-classes.teachers.destroy', [$schoolClass, $teacher]) }}" data-confirm="Remove this teacher from the class?">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="academic_year_id" value="{{ $selectedYear->id }}">
                                        <button type="submit" class="ui-link">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-4 py-8 text-center text-navy/60">No teachers assigned for {{ $selectedYear->name }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <form method="POST" action="{{ route('admin.school-classes.teachers.store', $schoolClass) }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <input type="hidden" name="academic_year_id" value="{{ $selectedYear->id }}">
                <label class="flex min-w-0 flex-1 flex-col gap-1 text-sm">
                    <span>Add teacher</span>
                    <select name="teacher_id" class="ui-input" required>
                        <option value="">Select a teacher</option>
                        @foreach ($availableTeachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) old('teacher_id') === (string) $teacher->id)>{{ $teacher->full_name }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="ui-btn-primary">Assign teacher</button>
            </form>
        @else
            <p class="text-sm text-navy/60">Add an academic year before assigning teachers.</p>
        @endif
    </section>
@endsection
