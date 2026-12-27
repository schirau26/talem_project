@extends('layouts.admin')

@section('title', 'Teachers')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Teachers</h1>
            <p class="mt-1 text-sm text-navy/60">Staff who can be assigned to a class for an academic year.</p>
        </div>
        <a href="{{ route('admin.teachers.create') }}" class="ui-btn-primary">New teacher</a>
    </div>

    <form method="GET" action="{{ route('admin.teachers.index') }}" class="mb-4 flex gap-3">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name, email, phone, or ID number" class="w-full max-w-md ui-input">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <button type="submit" class="ui-btn-secondary">Search</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.teachers.index" column="first_names" label="Name(s)" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.teachers.index" column="surname" label="Surname" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.teachers.index" column="email" label="Email" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.teachers.index" column="phone" label="Phone" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.teachers.index" column="is_active" label="Active" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($teachers as $teacher)
                    <tr
                        data-row-href="{{ route('admin.teachers.show', $teacher) }}"
                        tabindex="0"
                        aria-label="Open {{ $teacher->full_name }}"
                    >
                        <td class="px-4 py-3"><a href="{{ route('admin.teachers.show', $teacher) }}" class="ui-link">{{ $teacher->first_names }}</a></td>
                        <td class="px-4 py-3">{{ $teacher->surname }}</td>
                        <td class="px-4 py-3">{{ $teacher->email ?: '-' }}</td>
                        <td class="px-4 py-3">{{ $teacher->phone ?: '-' }}</td>
                        <td class="px-4 py-3">{{ $teacher->is_active ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.teachers.edit', $teacher) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-navy/60">No teachers found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $teachers->links() }}</div>
@endsection
