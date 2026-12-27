@extends('layouts.admin')

@section('title', 'Payments')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Payments</h1>
            <p class="mt-1 text-sm text-navy/60">Cash, EFT, and card payments recorded by staff.</p>
        </div>
        <a href="{{ route('admin.payments.create') }}" class="ui-btn-primary">Record payment</a>
    </div>

    <form method="GET" action="{{ route('admin.payments.index') }}" class="mb-4 grid gap-3 ui-panel md:grid-cols-4">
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
            <span>Method</span>
            <select name="method" class="ui-input">
                <option value="">All methods</option>
                @foreach ($methods as $method)
                    <option value="{{ $method->id }}" @selected((string) request('method') === (string) $method->id)>{{ $method->getLabel() }}</option>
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
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <div class="flex flex-wrap gap-3 md:col-span-4">
            <button type="submit" class="ui-btn-primary">Run report</button>
            <button type="submit" name="export" value="1" class="ui-btn-secondary">Download CSV</button>
            <a href="{{ route('admin.payments.index') }}" class="ui-btn-secondary">Clear filters</a>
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
        </div>
    @endif

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.payments.index" column="date" label="Date" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.payments.index" column="learner" label="Learner" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.payments.index" column="method" label="Method" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.payments.index" column="amount" label="Amount" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.payments.index" column="reference" label="Reference" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.payments.index" column="status" label="Status" :sort="$sort" :direction="$direction" />
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr
                        data-row-href="{{ route('admin.payments.show', $payment) }}"
                        tabindex="0"
                        aria-label="Open payment from {{ $payment->paid_on?->format('M j, Y') }}"
                    >
                        <td class="px-4 py-3"><a href="{{ route('admin.payments.show', $payment) }}" class="ui-link">{{ $payment->paid_on?->format('M j, Y') }}</a></td>
                        <td class="px-4 py-3">{{ $payment->learner?->filterLabel() }}</td>
                        <td class="px-4 py-3">{{ $payment->methodLabel() }}</td>
                        <td class="px-4 py-3">N$ {{ $payment->amount }}</td>
                        <td class="px-4 py-3">{{ $payment->reference ?: '-' }}</td>
                        <td class="px-4 py-3">
                            <x-status-badge :tone="$payment->status?->badgeTone() ?? 'navy'">{{ $payment->status?->getLabel() }}</x-status-badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-navy/60">No payments found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
