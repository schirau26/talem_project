@extends('layouts.admin')

@section('title', $invoice->description)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">{{ $invoice->description }}</h1>
            <p class="mt-1 text-sm text-navy/60">{{ $invoice->learner?->filterLabel() }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ $invoice->isArchived() ? route('admin.archives.invoices.index') : route('admin.invoices.index') }}" class="ui-btn-secondary">Back to invoices</a>
            @if ($invoice->learner && ! $invoice->isArchived())
                <a href="{{ route('admin.payments.create', ['learner_id' => $invoice->learner_id]) }}" class="ui-btn-primary">Record payment</a>
            @endif
        </div>
    </div>

    <section class="ui-panel">
        <dl class="grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">Year</dt><dd class="mt-1">{{ $invoice->academicYear?->name }}</dd></div>
            <div><dt class="text-navy/60">Class</dt><dd class="mt-1">{{ $invoice->application?->schoolClass?->name ?? '-' }}</dd></div>
            <div><dt class="text-navy/60">Amount</dt><dd class="mt-1">N$ {{ $invoice->amount }}</dd></div>
            <div><dt class="text-navy/60">Paid</dt><dd class="mt-1">N$ {{ $invoice->amount_paid }}</dd></div>
            <div><dt class="text-navy/60">Still due</dt><dd class="mt-1">N$ {{ $invoice->amount_due }}</dd></div>
            <div><dt class="text-navy/60">Due date</dt><dd class="mt-1">{{ $invoice->due_on?->format('M j, Y') }}</dd></div>
            <div><dt class="text-navy/60">Status</dt><dd class="mt-1"><x-status-badge :tone="$invoice->isOverdue() ? 'red' : ($invoice->status?->badgeTone() ?? 'navy')">{{ $invoice->status?->getLabel() }}{{ $invoice->isOverdue() ? ' · Overdue' : '' }}</x-status-badge></dd></div>
            <div><dt class="text-navy/60">Period</dt><dd class="mt-1">{{ $invoice->period_start?->format('M j, Y') }} – {{ $invoice->period_end?->format('M j, Y') }}</dd></div>
        </dl>
    </section>

    <section class="mt-6 ui-panel">
        <h2 class="font-display text-lg font-bold">Allocations</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <x-table-sort-header :route-name="$invoice->isArchived() ? 'admin.archives.invoices.show' : 'admin.invoices.show'" :route-parameters="['invoice' => $invoice]" column="payment" label="Payment" :sort="$sort" :direction="$direction" class="py-2" />
                        <x-table-sort-header :route-name="$invoice->isArchived() ? 'admin.archives.invoices.show' : 'admin.invoices.show'" :route-parameters="['invoice' => $invoice]" column="amount" label="Amount" :sort="$sort" :direction="$direction" class="py-2" />
                        <x-table-sort-header :route-name="$invoice->isArchived() ? 'admin.archives.invoices.show' : 'admin.invoices.show'" :route-parameters="['invoice' => $invoice]" column="status" label="Status" :sort="$sort" :direction="$direction" class="py-2" />
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoice->allocations as $allocation)
                        <tr
                            @if ($allocation->payment)
                                data-row-href="{{ $allocation->payment->isArchived() ? route('admin.archives.payments.show', $allocation->payment) : route('admin.payments.show', $allocation->payment) }}"
                                tabindex="0"
                                aria-label="Open payment from {{ $allocation->payment->paid_on?->format('M j, Y') }}"
                            @endif
                        >
                            <td class="py-2"><a href="{{ $allocation->payment?->isArchived() ? route('admin.archives.payments.show', $allocation->payment) : route('admin.payments.show', $allocation->payment) }}" class="ui-link">{{ $allocation->payment?->paid_on?->format('M j, Y') }} · {{ $allocation->payment?->methodLabel() }}</a></td>
                            <td class="py-2">N$ {{ $allocation->amount }}</td>
                            <td class="py-2"><x-status-badge :tone="$allocation->payment?->status?->badgeTone() ?? 'navy'">{{ $allocation->payment?->status?->getLabel() }}</x-status-badge></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-4 text-navy/60">No payments allocated yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
