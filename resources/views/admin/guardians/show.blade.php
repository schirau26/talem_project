@extends('layouts.admin')

@section('title', $guardian->full_name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $guardian->full_name }}</h1>
        <div class="flex gap-3">
            <a href="{{ route('admin.guardians.edit', $guardian) }}" class="ui-btn-primary">Edit</a>
            <form method="POST" action="{{ route('admin.guardians.destroy', $guardian) }}" onsubmit="return confirm('Delete this guardian? A parent linked to a child can only be removed by deleting the application, and only when they have no other child.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ui-btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <section class="ui-panel">
        <dl class="grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">ID number</dt><dd class="mt-1">{{ $guardian->id_number ?: '-' }}</dd></div>
            <div><dt class="text-navy/60">Cell number</dt><dd class="mt-1">{{ $guardian->cell_number ?: '-' }}</dd></div>
        </dl>
    </section>

    <section class="mt-6 ui-panel">
        <h2 class="font-display text-lg font-bold">Finance</h2>
        <p class="mt-2 text-sm text-navy/60">Family balance: N$ {{ $familyBalance }}</p>

        <h3 class="mt-6 font-medium">Linked children</h3>
        <div class="mt-3 grid gap-4">
            @forelse ($guardian->learners as $learner)
                <div class="rounded-lg border border-line p-4 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <a href="{{ route('admin.learners.show', $learner) }}" class="ui-link">{{ $learner->full_name }}</a>
                        <span>Balance: N$ {{ $learner->balance() }}</span>
                    </div>
                    <ul class="mt-3 space-y-1 text-navy/70">
                        @forelse ($learner->invoices as $invoice)
                            <li><a href="{{ route('admin.invoices.show', $invoice) }}" class="ui-link">{{ $invoice->description }}</a> · N$ {{ $invoice->amount }} · {{ $invoice->status?->getLabel() }}</li>
                        @empty
                            <li>No invoices yet.</li>
                        @endforelse
                    </ul>
                </div>
            @empty
                <p class="text-sm text-navy/60">No children linked.</p>
            @endforelse
        </div>

        <h3 class="mt-6 font-medium">Payments recorded for this guardian</h3>
        <div class="mt-3 overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th class="py-2 font-medium">Date</th>
                        <th class="py-2 font-medium">Learner</th>
                        <th class="py-2 font-medium">Amount</th>
                        <th class="py-2 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($guardian->payments as $payment)
                        <tr>
                            <td class="py-2"><a href="{{ route('admin.payments.show', $payment) }}" class="ui-link">{{ $payment->paid_on?->format('M j, Y') }}</a></td>
                            <td class="py-2">{{ $payment->learner?->full_name }}</td>
                            <td class="py-2">N$ {{ $payment->amount }}</td>
                            <td class="py-2"><x-status-badge :tone="$payment->status?->badgeTone() ?? 'navy'">{{ $payment->status?->getLabel() }}</x-status-badge></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-4 text-navy/60">No payments recorded for this guardian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
