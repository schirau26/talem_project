@extends('layouts.admin')

@section('title', 'Learners')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Learners</h1>
            <p class="mt-1 text-sm text-navy/60">Search a child without opening every application. New children are added through an application.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.learners.index') }}" class="mb-4 flex gap-3">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name" class="w-full max-w-md ui-input">
        <button type="submit" class="ui-btn-secondary">Search</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Name(s)</th>
                    <th class="px-4 py-3 font-medium">Surname</th>
                    <th class="px-4 py-3 font-medium">Date of birth</th>
                    <th class="px-4 py-3 font-medium">Age</th>
                    <th class="px-4 py-3 font-medium">Gender</th>
                    <th class="px-4 py-3 font-medium">Home language</th>
                    <th class="px-4 py-3 font-medium">Balance</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($learners as $learner)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.learners.show', $learner) }}" class="ui-link">{{ $learner->first_names }}</a></td>
                        <td class="px-4 py-3">{{ $learner->surname }}</td>
                        <td class="px-4 py-3">{{ $learner->date_of_birth?->format('M j, Y') }}</td>
                        <td class="px-4 py-3">{{ $learner->age ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $learner->gender?->getLabel() }}</td>
                        <td class="px-4 py-3">{{ $learner->home_language ?: '-' }}</td>
                        <td class="px-4 py-3">N$ {{ $learner->balance() }}</td>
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
