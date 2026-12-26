@extends('layouts.admin')

@section('title', 'Outstanding')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">Outstanding</h1>
        <p class="mt-1 text-sm text-navy/60">See who still owes for a selected month, including upcoming months. Figures run through {{ $asOf->format('M j, Y') }}.</p>
    </div>

    <form method="GET" action="{{ route('admin.outstanding.index') }}" class="mb-4 grid gap-3 ui-panel md:grid-cols-4">
        <label class="flex flex-col gap-1 text-sm">
            <span>Month</span>
            <input type="month" name="month" value="{{ $month }}" class="ui-input">
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Academic year</span>
            <select name="academic_year_id" class="ui-input">
                <option value="">All years</option>
                @foreach ($academicYears as $academicYear)
                    <option value="{{ $academicYear->id }}" @selected((string) request('academic_year_id') === (string) $academicYear->id)>{{ $academicYear->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Class</span>
            <select name="school_class_id" class="ui-input">
                <option value="">All classes</option>
                @foreach ($schoolClasses as $schoolClass)
                    <option value="{{ $schoolClass->id }}" @selected((string) request('school_class_id') === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Learner</span>
            <select name="learner_id" class="ui-input">
                <option value="">All learners</option>
                @foreach ($learners as $learner)
                    <option value="{{ $learner->id }}" @selected((string) request('learner_id') === (string) $learner->id)>{{ $learner->full_name }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex gap-3 md:col-span-4">
            <button type="submit" class="ui-btn-primary">Show outstanding</button>
            <button type="submit" name="export" value="1" class="ui-btn-secondary">Download CSV</button>
        </div>
    </form>

    <h2 class="mb-3 font-display text-lg font-bold">Whole school</h2>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <div class="ui-panel">
            <p class="text-sm text-navy/60">Generated so far</p>
            <p class="mt-2 text-3xl font-semibold">N$ {{ $school['generated'] }}</p>
            <p class="mt-1 text-sm text-navy/60">Bills whose period has already started</p>
        </div>
        <div class="ui-panel">
            <p class="text-sm text-navy/60">Collected so far</p>
            <p class="mt-2 text-3xl font-semibold">N$ {{ $school['collected'] }}</p>
            <p class="mt-1 text-sm text-navy/60">Payments applied to those bills</p>
        </div>
        <div class="ui-panel">
            <p class="text-sm text-navy/60">Outstanding</p>
            <p class="mt-2 text-3xl font-semibold">N$ {{ $school['outstanding'] }}</p>
            <p class="mt-1 text-sm text-navy/60">Generated minus collected</p>
        </div>
        <div class="ui-panel">
            <p class="text-sm text-navy/60">Collection rate</p>
            <p class="mt-2 text-3xl font-semibold">{{ $school['collection_rate'] }}%</p>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-navy/10">
                <div class="h-2 rounded-full bg-brand-red" style="width: {{ min((float) $school['collection_rate'], 100) }}%"></div>
            </div>
            <p class="mt-2 text-sm text-navy/60">Share of started bills already collected</p>
        </div>
        <div class="ui-panel">
            <p class="text-sm text-navy/60">Outstanding learners</p>
            <p class="mt-2 text-3xl font-semibold">{{ $school['outstanding_learners'] }}</p>
            <p class="mt-1 text-sm text-navy/60">Learners who still owe on started bills</p>
        </div>
        <div class="ui-panel">
            <p class="text-sm text-navy/60">Overdue</p>
            <p class="mt-2 text-3xl font-semibold">N$ {{ $school['overdue'] }}</p>
            <p class="mt-1 text-sm text-navy/60">Still due after the invoice due date</p>
        </div>
    </div>

    @if ($classSummary)
        <h2 class="mt-8 mb-3 font-display text-lg font-bold">Selected class</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div class="ui-panel">
                <p class="text-sm text-navy/60">Generated so far</p>
                <p class="mt-2 text-3xl font-semibold">N$ {{ $classSummary['generated'] }}</p>
            </div>
            <div class="ui-panel">
                <p class="text-sm text-navy/60">Collected so far</p>
                <p class="mt-2 text-3xl font-semibold">N$ {{ $classSummary['collected'] }}</p>
            </div>
            <div class="ui-panel">
                <p class="text-sm text-navy/60">Outstanding</p>
                <p class="mt-2 text-3xl font-semibold">N$ {{ $classSummary['outstanding'] }}</p>
            </div>
            <div class="ui-panel">
                <p class="text-sm text-navy/60">Collection rate</p>
                <p class="mt-2 text-3xl font-semibold">{{ $classSummary['collection_rate'] }}%</p>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-navy/10">
                    <div class="h-2 rounded-full bg-brand-red" style="width: {{ min((float) $classSummary['collection_rate'], 100) }}%"></div>
                </div>
            </div>
            <div class="ui-panel">
                <p class="text-sm text-navy/60">Outstanding learners</p>
                <p class="mt-2 text-3xl font-semibold">{{ $classSummary['outstanding_learners'] }}</p>
            </div>
            <div class="ui-panel">
                <p class="text-sm text-navy/60">Overdue</p>
                <p class="mt-2 text-3xl font-semibold">N$ {{ $classSummary['overdue'] }}</p>
            </div>
        </div>
    @endif

    @foreach ($learnerSummaries as $learnerSummary)
        <section class="mt-8 ui-panel">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-display text-lg font-bold">{{ $learnerSummary['learner_name'] }}</h2>
                    <p class="mt-1 text-sm text-navy/60">Bills for this learner through the selected month.</p>
                </div>
                <div class="flex gap-3">
                    <a href="{{ route('admin.learners.show', $learnerSummary['learner_id']) }}" class="ui-btn-secondary">Open learner</a>
                    <a href="{{ route('admin.payments.create', ['learner_id' => $learnerSummary['learner_id']]) }}" class="ui-btn-primary">Record payment</a>
                </div>
            </div>
            <dl class="mt-4 grid gap-4 text-sm md:grid-cols-4">
                <div><dt class="text-navy/60">Generated so far</dt><dd class="mt-1">N$ {{ $learnerSummary['generated'] }}</dd></div>
                <div><dt class="text-navy/60">Collected so far</dt><dd class="mt-1">N$ {{ $learnerSummary['collected'] }}</dd></div>
                <div><dt class="text-navy/60">Outstanding</dt><dd class="mt-1">N$ {{ $learnerSummary['outstanding'] }}</dd></div>
                <div><dt class="text-navy/60">Overdue</dt><dd class="mt-1">N$ {{ $learnerSummary['overdue'] }}</dd></div>
            </dl>
        </section>
    @endforeach

    <h2 class="mt-8 mb-3 font-display text-lg font-bold">Class breakdown</h2>
    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Class</th>
                    <th class="px-4 py-3 font-medium">Generated</th>
                    <th class="px-4 py-3 font-medium">Collected</th>
                    <th class="px-4 py-3 font-medium">Outstanding</th>
                    <th class="px-4 py-3 font-medium">Collection rate</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($classBreakdown as $classRow)
                    <tr>
                        <td class="px-4 py-3">{{ $classRow['class_name'] }}</td>
                        <td class="px-4 py-3">N$ {{ $classRow['generated'] }}</td>
                        <td class="px-4 py-3">N$ {{ $classRow['collected'] }}</td>
                        <td class="px-4 py-3">N$ {{ $classRow['outstanding'] }}</td>
                        <td class="px-4 py-3">{{ $classRow['collection_rate'] }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-navy/60">No started invoices found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="mt-8 mb-3 font-display text-lg font-bold">Learners outstanding for {{ $monthLabel }}</h2>
    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Learner</th>
                    <th class="px-4 py-3 font-medium">Class</th>
                    <th class="px-4 py-3 font-medium">Invoice</th>
                    <th class="px-4 py-3 font-medium">Amount</th>
                    <th class="px-4 py-3 font-medium">Paid</th>
                    <th class="px-4 py-3 font-medium">Still due</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($outstandingRows as $row)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.learners.show', $row['learner_id']) }}" class="ui-link">{{ $row['learner_name'] }}</a></td>
                        <td class="px-4 py-3">{{ $row['class_name'] }}</td>
                        <td class="px-4 py-3"><a href="{{ route('admin.invoices.show', $row['invoice_id']) }}" class="ui-link">{{ $row['description'] }}</a></td>
                        <td class="px-4 py-3">N$ {{ $row['amount'] }}</td>
                        <td class="px-4 py-3">N$ {{ $row['paid'] }}</td>
                        <td class="px-4 py-3">N$ {{ $row['due'] }}</td>
                        <td class="px-4 py-3">
                            <x-status-badge :tone="$row['overdue'] ? 'red' : 'amber'">{{ $row['overdue'] ? 'Overdue' : 'Due' }}</x-status-badge>
                        </td>
                        <td class="px-4 py-3"><a href="{{ route('admin.payments.create', ['learner_id' => $row['learner_id']]) }}" class="ui-link">Record payment</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-navy/60">No learners are outstanding for this month.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $outstandingRows->links() }}</div>
@endsection
