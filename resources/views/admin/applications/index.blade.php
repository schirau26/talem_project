@extends('layouts.admin')

@section('title', 'Applications')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Applications</h1>
            <p class="mt-1 text-base text-navy/60">Choose an application from the list, or capture a new admission form.</p>
        </div>
        <a href="{{ route('admin.applications.create') }}" class="ui-btn-primary">New application</a>
    </div>

    <section class="mb-6 ui-panel">
        <h2 class="font-display text-lg font-bold">Filters</h2>
        <form method="GET" action="{{ route('admin.applications.index') }}" class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <label class="flex flex-col gap-1 text-sm">
                <span>Learner</span>
                <select name="learner_id" class="ui-input text-base" aria-label="Filter by learner">
                    <option value="">All learners</option>
                    @foreach ($learnerOptions as $learnerOption)
                        <option value="{{ $learnerOption->id }}" @selected((string) request('learner_id') === (string) $learnerOption->id)>{{ $learnerOption->full_name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Application number</span>
                <input type="search" name="application_number" value="{{ request('application_number') }}" placeholder="Filter number" class="ui-input text-base" aria-label="Filter by application number">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Class</span>
                <select name="school_class_id" class="ui-input text-base" aria-label="Filter by class">
                    <option value="">All classes</option>
                    @foreach ($schoolClasses as $schoolClass)
                        <option value="{{ $schoolClass->id }}" @selected((string) request('school_class_id') === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Year</span>
                <select name="academic_year_id" class="ui-input text-base" aria-label="Filter by year">
                    <option value="">All years</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}" @selected((string) request('academic_year_id') === (string) $academicYear->id)>{{ $academicYear->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Payment method</span>
                <select name="payment_method" class="ui-input text-base" aria-label="Filter by payment method">
                    <option value="">All methods</option>
                    @foreach ($paymentMethods as $paymentMethod)
                        <option value="{{ $paymentMethod->value }}" @selected(request('payment_method') === $paymentMethod->value)>{{ $paymentMethod->getLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Signed on</span>
                <input type="date" name="signed_on" value="{{ request('signed_on') }}" class="ui-input text-base" aria-label="Filter by signed on">
            </label>

            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="direction" value="{{ $direction }}">

            <div class="flex flex-wrap items-end gap-3">
                <button type="submit" class="ui-btn-secondary text-base">Search</button>
                <a href="{{ route('admin.applications.index') }}" class="ui-btn-secondary text-base">Clear</a>
            </div>
        </form>
    </section>

    <div class="ui-table-wrap ui-table-wrap-learners">
        <table class="ui-table ui-table-learners text-sm">
            <thead>
                <tr>
                    @foreach ([
                        'application_number' => 'Application number',
                        'learner' => 'Learner',
                        'school_class' => 'Class',
                        'academic_year' => 'Year',
                        'payment_method' => 'Payment method',
                        'signed_on' => 'Signed on',
                    ] as $column => $label)
                        @php
                            $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
                            $sortUrl = route('admin.applications.index', array_merge(request()->except(['page', 'sort', 'direction']), [
                                'sort' => $column,
                                'direction' => $nextDirection,
                            ]));
                        @endphp
                        <th class="px-3 py-3 text-sm font-semibold whitespace-nowrap">
                            <a href="{{ $sortUrl }}" class="inline-flex items-center gap-1 text-white hover:text-white/80">
                                <span>{{ $label }}</span>
                                @if ($sort === $column)
                                    <span aria-hidden="true">{{ $direction === 'asc' ? '▲' : '▼' }}</span>
                                    <span class="sr-only">Sorted {{ $direction === 'asc' ? 'ascending' : 'descending' }}</span>
                                @endif
                            </a>
                        </th>
                    @endforeach
                    <th class="px-3 py-3 text-sm font-semibold"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $application)
                    <tr
                        data-row-href="{{ route('admin.applications.show', $application) }}"
                        tabindex="0"
                        aria-label="Open {{ $application->application_number }}"
                    >
                        <td class="px-3 py-3 text-sm whitespace-nowrap"><a href="{{ route('admin.applications.show', $application) }}" class="ui-link">{{ $application->application_number }}</a></td>
                        <td class="px-3 py-3 text-sm whitespace-nowrap">{{ $application->learner?->full_name }}</td>
                        <td class="px-3 py-3 text-sm whitespace-nowrap">{{ $application->schoolClass?->name }}</td>
                        <td class="px-3 py-3 text-sm whitespace-nowrap">{{ $application->academicYear?->name }}</td>
                        <td class="px-3 py-3 text-sm whitespace-nowrap">{{ $application->financialAgreement?->payment_method?->getLabel() ?? '-' }}</td>
                        <td class="px-3 py-3 text-sm whitespace-nowrap">{{ $application->signed_on?->format('M j, Y') ?? '-' }}</td>
                        <td class="px-3 py-3 text-right text-sm whitespace-nowrap">
                            <a href="{{ route('admin.applications.edit', $application) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-3 py-8 text-center text-sm text-navy/60">No applications found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $applications->links() }}</div>
@endsection
