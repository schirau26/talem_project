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
        <select name="learner_id" class="ui-input">
            <option value="">All learners</option>
            @foreach ($learners as $learner)
                <option value="{{ $learner->id }}" @selected((string) request('learner_id') === (string) $learner->id)>{{ $learner->full_name }}</option>
            @endforeach
        </select>
        <select name="method" class="ui-input">
            <option value="">All methods</option>
            @foreach ($methods as $method)
                <option value="{{ $method->value }}" @selected(request('method') === $method->value)>{{ $method->getLabel() }}</option>
            @endforeach
        </select>
        <select name="status" class="ui-input">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->getLabel() }}</option>
            @endforeach
        </select>
        <button type="submit" class="ui-btn-secondary md:w-fit">Filter</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Learner</th>
                    <th class="px-4 py-3 font-medium">Method</th>
                    <th class="px-4 py-3 font-medium">Amount</th>
                    <th class="px-4 py-3 font-medium">Reference</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.payments.show', $payment) }}" class="ui-link">{{ $payment->paid_on?->format('M j, Y') }}</a></td>
                        <td class="px-4 py-3">{{ $payment->learner?->full_name }}</td>
                        <td class="px-4 py-3">{{ $payment->method?->getLabel() }}</td>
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
