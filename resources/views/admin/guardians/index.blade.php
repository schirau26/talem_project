@extends('layouts.admin')

@section('title', 'Guardians')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Guardians</h1>
            <p class="mt-1 text-base text-navy/60">Choose a parent from the list. ID numbers stay off this list. New parents are added through an application.</p>
        </div>
    </div>

    <section class="mb-6 ui-panel">
        <h2 class="font-display text-lg font-bold">Filters</h2>
        <form method="GET" action="{{ route('admin.guardians.index') }}" class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <label class="flex flex-col gap-1 text-sm">
                <span>Guardian</span>
                <select name="guardian_id" class="ui-input text-base" aria-label="Filter by guardian">
                    <option value="">All guardians</option>
                    @foreach ($guardianOptions as $guardianOption)
                        <option value="{{ $guardianOption->id }}" @selected((string) request('guardian_id') === (string) $guardianOption->id)>{{ $guardianOption->full_name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Name(s)</span>
                <input type="search" name="first_names" value="{{ request('first_names') }}" placeholder="Filter name" class="ui-input text-base" aria-label="Filter by name">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Surname</span>
                <input type="search" name="surname" value="{{ request('surname') }}" placeholder="Filter surname" class="ui-input text-base" aria-label="Filter by surname">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Cell number</span>
                <input type="search" name="cell_number" value="{{ request('cell_number') }}" placeholder="Filter cell number" class="ui-input text-base" aria-label="Filter by cell number">
            </label>

            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="direction" value="{{ $direction }}">

            <div class="flex flex-wrap items-end gap-3">
                <button type="submit" class="ui-btn-secondary text-base">Search</button>
                <a href="{{ route('admin.guardians.index') }}" class="ui-btn-secondary text-base">Clear</a>
            </div>
        </form>
    </section>

    <div class="ui-table-wrap ui-table-wrap-learners">
        <table class="ui-table ui-table-learners text-base">
            <thead>
                <tr>
                    @foreach ([
                        'first_names' => 'Name(s)',
                        'surname' => 'Surname',
                        'cell_number' => 'Cell number',
                    ] as $column => $label)
                        @php
                            $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
                            $sortUrl = route('admin.guardians.index', array_merge(request()->except(['page', 'sort', 'direction']), [
                                'sort' => $column,
                                'direction' => $nextDirection,
                            ]));
                        @endphp
                        <th class="px-4 py-4 text-base font-semibold">
                            <a href="{{ $sortUrl }}" class="inline-flex items-center gap-1 text-white hover:text-white/80">
                                <span>{{ $label }}</span>
                                @if ($sort === $column)
                                    <span aria-hidden="true">{{ $direction === 'asc' ? '▲' : '▼' }}</span>
                                    <span class="sr-only">Sorted {{ $direction === 'asc' ? 'ascending' : 'descending' }}</span>
                                @endif
                            </a>
                        </th>
                    @endforeach
                    <th class="px-4 py-4 text-base font-semibold"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($guardians as $guardian)
                    <tr
                        data-row-href="{{ route('admin.guardians.show', $guardian) }}"
                        tabindex="0"
                        aria-label="Open {{ $guardian->full_name }}"
                    >
                        <td class="px-4 py-4 text-lg"><a href="{{ route('admin.guardians.show', $guardian) }}" class="ui-link">{{ $guardian->first_names }}</a></td>
                        <td class="px-4 py-4 text-lg">{{ $guardian->surname }}</td>
                        <td class="px-4 py-4 text-base">{{ $guardian->cell_number ?: '-' }}</td>
                        <td class="px-4 py-4 text-right text-base">
                            <a href="{{ route('admin.guardians.edit', $guardian) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-base text-navy/60">No guardians found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $guardians->links() }}</div>
@endsection
