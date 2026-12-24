@extends('layouts.admin')

@section('title', 'Guardians')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Guardians</h1>
            <p class="mt-1 text-sm text-navy/60">Search by name or cell number. ID numbers stay off this list. New parents are added through an application.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.guardians.index') }}" class="mb-4 flex gap-3">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name or cell number" class="w-full max-w-md ui-input">
        <button type="submit" class="ui-btn-secondary">Search</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Name(s)</th>
                    <th class="px-4 py-3 font-medium">Surname</th>
                    <th class="px-4 py-3 font-medium">Cell number</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($guardians as $guardian)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.guardians.show', $guardian) }}" class="ui-link">{{ $guardian->first_names }}</a></td>
                        <td class="px-4 py-3">{{ $guardian->surname }}</td>
                        <td class="px-4 py-3">{{ $guardian->cell_number ?: '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.guardians.edit', $guardian) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-navy/60">No guardians found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $guardians->links() }}</div>
@endsection
