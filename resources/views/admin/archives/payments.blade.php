@extends('layouts.admin')

@section('title', 'Archived payments')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">Archived payments</h1>
        <p class="mt-1 text-sm text-navy/60">Payments that only paid archived invoices.</p>
    </div>

    <form method="GET" action="{{ route('admin.archives.payments.index') }}" class="mb-4 grid gap-3 ui-panel md:grid-cols-4">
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
        <div class="flex flex-wrap gap-3 md:col-span-4">
            <button type="submit" class="ui-btn-primary">Show payments</button>
            <a href="{{ route('admin.archives.payments.index') }}" class="ui-btn-secondary">Clear filters</a>
        </div>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Learner</th>
                    <th class="px-4 py-3 font-medium">Method</th>
                    <th class="px-4 py-3 font-medium">Amount</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr
                        data-row-href="{{ route('admin.archives.payments.show', $payment) }}"
                        tabindex="0"
                        aria-label="Open payment from {{ $payment->paid_on?->format('M j, Y') }}"
                    >
                        <td class="px-4 py-3"><a href="{{ route('admin.archives.payments.show', $payment) }}" class="ui-link">{{ $payment->paid_on?->format('M j, Y') }}</a></td>
                        <td class="px-4 py-3">{{ $payment->learner?->filterLabel() }}</td>
                        <td class="px-4 py-3">{{ $payment->methodLabel() }}</td>
                        <td class="px-4 py-3">N$ {{ $payment->amount }}</td>
                        <td class="px-4 py-3">
                            <x-status-badge :tone="$payment->status?->badgeTone() ?? 'navy'">{{ $payment->status?->getLabel() }}</x-status-badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-navy/60">No archived payments found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
