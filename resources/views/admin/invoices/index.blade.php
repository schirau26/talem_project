@extends('layouts.admin')

@section('title', 'Invoices')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">Invoices</h1>
        <p class="mt-1 text-sm text-navy/60">Bills created when a learner is enrolled.</p>
    </div>

    <form method="GET" action="{{ route('admin.invoices.index') }}" class="mb-4 grid gap-3 ui-panel md:grid-cols-4">
        <label class="flex flex-col gap-1 text-sm">
            <span>Learner</span>
            <select name="learner_id" class="ui-input">
                <option value="">All learners</option>
                @foreach ($learners as $learner)
                    <option value="{{ $learner->id }}" @selected((string) request('learner_id') === (string) $learner->id)>{{ $learner->filterLabel() }}</option>
                @endforeach
            </select>
        </label>
        <x-student-number-filter />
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
            <span>Status</span>
            <select name="status" class="ui-input">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->getLabel() }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Due date</span>
            <select name="overdue" class="ui-input">
                <option value="">All due dates</option>
                <option value="1" @selected(request()->boolean('overdue'))>Overdue only</option>
            </select>
        </label>
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <div class="flex flex-wrap gap-3 md:col-span-4">
            <button type="submit" class="ui-btn-primary">Run report</button>
            <button type="submit" name="export" value="1" class="ui-btn-secondary">Download CSV</button>
            <a href="{{ route('admin.invoices.index') }}" class="ui-btn-secondary">Clear filters</a>
        </div>
    </form>

    @if ($recordCount > 0)
        <div class="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-metric-card
                label="Records"
                :value="$recordCount"
                hint="Rows in this list"
                icon="document"
            />
            <x-metric-card
                label="Total Amount"
                :value="'N$ '.$totals['Amount']"
                hint="Sum of the Amount column"
                icon="banknotes"
                tone="red"
            />
            <x-metric-card
                label="Total Due amount"
                :value="'N$ '.$totals['Due amount']"
                hint="Sum of the Due amount column"
                icon="banknotes"
                tone="red"
            />
        </div>
    @endif

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.invoices.index" column="learner" label="Learner" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.invoices.index" column="description" label="Description" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.invoices.index" column="due" label="Due" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.invoices.index" column="amount" label="Amount" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.invoices.index" column="due_amount" label="Due amount" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.invoices.index" column="status" label="Status" :sort="$sort" :direction="$direction" />
                </tr>
            </thead>
            <tbody>
                @forelse ($invoices as $invoice)
                    <tr
                        data-row-href="{{ route('admin.invoices.show', $invoice) }}"
                        tabindex="0"
                        aria-label="Open invoice for {{ $invoice->learner?->full_name }}"
                    >
                        <td class="px-4 py-3"><a href="{{ route('admin.invoices.show', $invoice) }}" class="ui-link">{{ $invoice->learner?->filterLabel() }}</a></td>
                        <td class="px-4 py-3">{{ $invoice->description }}</td>
                        <td class="px-4 py-3">{{ $invoice->due_on?->format('M j, Y') }}</td>
                        <td class="px-4 py-3">N$ {{ $invoice->amount }}</td>
                        <td class="px-4 py-3">N$ {{ $invoice->amount_due }}</td>
                        <td class="px-4 py-3">
                            <x-status-badge :tone="$invoice->isOverdue() ? 'red' : ($invoice->status?->badgeTone() ?? 'navy')">
                                {{ $invoice->status?->getLabel() }}{{ $invoice->isOverdue() ? ' · Overdue' : '' }}
                            </x-status-badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-navy/60">No invoices found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $invoices->links() }}</div>
@endsection
