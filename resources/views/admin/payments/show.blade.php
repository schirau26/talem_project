@extends('layouts.admin')

@section('title', 'Payment')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">N$ {{ $payment->amount }} · {{ $payment->methodLabel() }}</h1>
            <p class="mt-1 text-sm text-navy/60">{{ $payment->learner?->filterLabel() }} · {{ $payment->paid_on?->format('M j, Y') }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ $payment->isArchived() ? route('admin.archives.payments.index') : route('admin.payments.index') }}" class="ui-btn-secondary">Back to payments</a>
            <a href="{{ route('admin.payments.receipt', $payment) }}" class="ui-btn-secondary">Download receipt</a>
            @if ($payment->isRecorded() && ! $payment->isArchived())
                <form method="POST" action="{{ route('admin.payments.reverse', $payment) }}" data-confirm="Reverse this payment? The amount will stay in history and stop counting toward the balance.">
                    @csrf
                    <button type="submit" class="ui-btn-danger">Reverse payment</button>
                </form>
            @endif
        </div>
    </div>

    <section class="ui-panel">
        <dl class="grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">Guardian</dt><dd class="mt-1">{{ $payment->guardian?->full_name ?? '-' }}</dd></div>
            <div><dt class="text-navy/60">Reference</dt><dd class="mt-1">{{ $payment->reference ?: '-' }}</dd></div>
            <div><dt class="text-navy/60">Received by</dt><dd class="mt-1">{{ $payment->receivedBy?->name ?? '-' }}</dd></div>
            <div><dt class="text-navy/60">Status</dt><dd class="mt-1"><x-status-badge :tone="$payment->status?->badgeTone() ?? 'navy'">{{ $payment->status?->getLabel() }}</x-status-badge></dd></div>
            <div class="md:col-span-2"><dt class="text-navy/60">Notes</dt><dd class="mt-1">{{ $payment->notes ?: '-' }}</dd></div>
        </dl>
    </section>

    <section class="mt-6 ui-panel">
        <h2 class="font-display text-lg font-bold">Allocated to invoices</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <x-table-sort-header :route-name="$payment->isArchived() ? 'admin.archives.payments.show' : 'admin.payments.show'" :route-parameters="['payment' => $payment]" column="invoice" label="Invoice" :sort="$sort" :direction="$direction" class="py-2" />
                        <x-table-sort-header :route-name="$payment->isArchived() ? 'admin.archives.payments.show' : 'admin.payments.show'" :route-parameters="['payment' => $payment]" column="amount" label="Amount" :sort="$sort" :direction="$direction" class="py-2" />
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payment->allocations as $allocation)
                        <tr
                            @if ($allocation->invoice)
                                data-row-href="{{ $allocation->invoice->isArchived() ? route('admin.archives.invoices.show', $allocation->invoice) : route('admin.invoices.show', $allocation->invoice) }}"
                                tabindex="0"
                                aria-label="Open {{ $allocation->invoice->description }}"
                            @endif
                        >
                            <td class="py-2"><a href="{{ $allocation->invoice?->isArchived() ? route('admin.archives.invoices.show', $allocation->invoice) : route('admin.invoices.show', $allocation->invoice) }}" class="ui-link">{{ $allocation->invoice?->description }}</a></td>
                            <td class="py-2">N$ {{ $allocation->amount }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="py-4 text-navy/60">This payment was kept as credit because no open invoices were available.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
