@extends('layouts.admin')

@section('title', 'School classes')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">School classes</h1>
            <p class="mt-1 text-sm text-navy/60">These names appear in the application class dropdown.</p>
        </div>
        <a href="{{ route('admin.school-classes.create') }}" class="ui-btn-primary">New school class</a>
    </div>

    <form method="GET" action="{{ route('admin.school-classes.index') }}" class="mb-4 flex gap-3">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search class name" class="w-full max-w-md ui-input">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <button type="submit" class="ui-btn-secondary">Search</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.school-classes.index" column="name" label="Name" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.school-classes.index" column="sort_order" label="Sort order" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium">Teachers</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($schoolClasses as $schoolClass)
                    <tr
                        data-row-href="{{ route('admin.school-classes.show', $schoolClass) }}"
                        tabindex="0"
                        aria-label="Open {{ $schoolClass->name }}"
                    >
                        <td class="px-4 py-3"><a href="{{ route('admin.school-classes.show', $schoolClass) }}" class="ui-link">{{ $schoolClass->name }}</a></td>
                        <td class="px-4 py-3">{{ $schoolClass->sort_order }}</td>
                        <td class="px-4 py-3">{{ $schoolClass->teachers->map->full_name->filter()->join(', ') ?: '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.school-classes.edit', $schoolClass) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-navy/60">No school classes found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $schoolClasses->links() }}</div>
@endsection
