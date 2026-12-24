@extends('layouts.admin')

@section('title', $learner->full_name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $learner->full_name }}</h1>
        <div class="flex gap-3">
            <a href="{{ route('admin.payments.create', ['learner_id' => $learner->id]) }}" class="ui-btn-primary">Record payment</a>
            <a href="{{ route('admin.learners.edit', $learner) }}" class="ui-btn-secondary">Edit</a>
            <form method="POST" action="{{ route('admin.learners.destroy', $learner) }}" onsubmit="return confirm('Delete the application to remove this child.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ui-btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <section class="ui-panel">
        <dl class="grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">Date of birth</dt><dd class="mt-1">{{ $learner->date_of_birth?->format('M j, Y') }}</dd></div>
            <div><dt class="text-navy/60">Age</dt><dd class="mt-1">{{ $learner->age ?? '-' }}</dd></div>
            <div><dt class="text-navy/60">Gender</dt><dd class="mt-1">{{ $learner->gender?->getLabel() }}</dd></div>
            <div><dt class="text-navy/60">Nationality</dt><dd class="mt-1">{{ $learner->nationality ?: '-' }}</dd></div>
            <div><dt class="text-navy/60">Home language</dt><dd class="mt-1">{{ $learner->home_language ?: '-' }}</dd></div>
        </dl>
    </section>

    <section class="mt-6 ui-panel">
        <h2 class="font-display text-lg font-bold">Finance</h2>
        <dl class="mt-4 grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">Balance</dt><dd class="mt-1">N$ {{ $learner->balance() }}</dd></div>
            <div><dt class="text-navy/60">Arrears</dt><dd class="mt-1">N$ {{ $learner->arrearsAmount() }}</dd></div>
        </dl>

        <h3 class="mt-6 font-medium">Invoices</h3>
        <div class="mt-3 overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th class="py-2 font-medium">Description</th>
                        <th class="py-2 font-medium">Due</th>
                        <th class="py-2 font-medium">Amount</th>
                        <th class="py-2 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($learner->invoices as $invoice)
                        <tr>
                            <td class="py-2"><a href="{{ route('admin.invoices.show', $invoice) }}" class="ui-link">{{ $invoice->description }}</a></td>
                            <td class="py-2">{{ $invoice->due_on?->format('M j, Y') }}</td>
                            <td class="py-2">N$ {{ $invoice->amount }}</td>
                            <td class="py-2"><x-status-badge :tone="$invoice->status?->badgeTone() ?? 'navy'">{{ $invoice->status?->getLabel() }}</x-status-badge></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-4 text-navy/60">No invoices yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h3 class="mt-6 font-medium">Payments</h3>
        <div class="mt-3 overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th class="py-2 font-medium">Date</th>
                        <th class="py-2 font-medium">Method</th>
                        <th class="py-2 font-medium">Amount</th>
                        <th class="py-2 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($learner->payments as $payment)
                        <tr>
                            <td class="py-2"><a href="{{ route('admin.payments.show', $payment) }}" class="ui-link">{{ $payment->paid_on?->format('M j, Y') }}</a></td>
                            <td class="py-2">{{ $payment->method?->getLabel() }}</td>
                            <td class="py-2">N$ {{ $payment->amount }}</td>
                            <td class="py-2"><x-status-badge :tone="$payment->status?->badgeTone() ?? 'navy'">{{ $payment->status?->getLabel() }}</x-status-badge></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-4 text-navy/60">No payments recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @php
        $schoolListItems = $learner->learnerEnrolmentItems
            ->sortByDesc(fn ($item) => $item->academicYear?->name)
            ->groupBy('academic_year_id');
    @endphp

    <section class="mt-6 ui-panel">
        <h2 class="font-display text-lg font-bold">School list</h2>
        @forelse ($schoolListItems as $yearItems)
            @php
                $doneCount = $yearItems->filter(fn ($item) => $item->status?->isComplete())->count();
                $application = $yearItems->first()?->application;
            @endphp
            <div class="mt-4 flex flex-col gap-2 text-sm sm:flex-row sm:items-center sm:justify-between">
                <p>
                    {{ $yearItems->first()?->academicYear?->name }}:
                    {{ $doneCount }} / {{ $yearItems->count() }} done
                </p>
                @if ($application)
                    <a href="{{ route('admin.school-lists.show', $application) }}" class="ui-link">Open checklist</a>
                @endif
            </div>
        @empty
            <p class="mt-4 text-sm text-navy/60">No school list yet. A list is created when the child is enrolled.</p>
        @endforelse
    </section>
@endsection
