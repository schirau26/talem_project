@extends('layouts.admin')

@section('title', 'Applications')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Applications</h1>
            <p class="mt-1 text-sm text-navy/60">Search, filter, and open captured admission forms.</p>
        </div>
        <a href="{{ route('admin.applications.create') }}" class="ui-btn-primary">New application</a>
    </div>

    <form method="GET" action="{{ route('admin.applications.index') }}" class="mb-4 grid gap-3 ui-panel md:grid-cols-5">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search number or learner" class="ui-input md:col-span-2">
        <select name="academic_year_id" class="ui-input">
            <option value="">All years</option>
            @foreach ($academicYears as $academicYear)
                <option value="{{ $academicYear->id }}" @selected((string) request('academic_year_id') === (string) $academicYear->id)>{{ $academicYear->name }}</option>
            @endforeach
        </select>
        <select name="school_class_id" class="ui-input">
            <option value="">All classes</option>
            @foreach ($schoolClasses as $schoolClass)
                <option value="{{ $schoolClass->id }}" @selected((string) request('school_class_id') === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
            @endforeach
        </select>
        <select name="status" class="ui-input">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->getLabel() }}</option>
            @endforeach
        </select>
        <button type="submit" class="ui-btn-secondary md:col-span-5 md:w-fit">Filter</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Application number</th>
                    <th class="px-4 py-3 font-medium">Learner</th>
                    <th class="px-4 py-3 font-medium">Class</th>
                    <th class="px-4 py-3 font-medium">Year</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium">Payment method</th>
                    <th class="px-4 py-3 font-medium">Signed on</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $application)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.applications.show', $application) }}" class="ui-link">{{ $application->application_number }}</a></td>
                        <td class="px-4 py-3">{{ $application->learner?->full_name }}</td>
                        <td class="px-4 py-3">{{ $application->schoolClass?->name }}</td>
                        <td class="px-4 py-3">{{ $application->academicYear?->name }}</td>
                        <td class="px-4 py-3">
                            <x-status-badge :tone="$application->status?->badgeTone() ?? 'navy'">{{ $application->status?->getLabel() }}</x-status-badge>
                        </td>
                        <td class="px-4 py-3">{{ $application->financialAgreement?->payment_method?->getLabel() ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $application->signed_on?->format('M j, Y') ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.applications.edit', $application) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-navy/60">No applications found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $applications->links() }}</div>
@endsection
