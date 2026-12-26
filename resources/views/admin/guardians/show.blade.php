@extends('layouts.admin')

@section('title', $guardian->full_name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $guardian->full_name }}</h1>
        <div class="flex gap-3">
            <a href="{{ route('admin.guardians.edit', $guardian) }}" class="ui-btn-primary">Edit</a>
            <form method="POST" action="{{ route('admin.guardians.destroy', $guardian) }}" data-confirm="Delete this guardian? A parent linked to a child can only be removed by deleting the application, and only when they have no other child.">
                @csrf
                @method('DELETE')
                <button type="submit" class="ui-btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <section class="ui-card overflow-hidden">
        <div class="flex flex-col lg:flex-row">
            <div class="flex flex-col items-center justify-center gap-4 bg-navy px-8 py-8 text-center text-white lg:w-80">
                <p class="flex items-center gap-2 text-sm font-medium tracking-wide text-white/70">
                    <x-icon name="users" class="h-4 w-4" />
                    <span>Guardian</span>
                </p>
                <div class="flex h-40 w-40 items-center justify-center rounded-full bg-white/15 text-white/70 ring-4 ring-white/80 shadow-lg" role="img" aria-label="Guardian profile">
                    <x-icon name="user" class="h-20 w-20" />
                </div>
                <div class="flex flex-col gap-2">
                    <h2 class="font-display text-2xl font-bold leading-tight">{{ $guardian->full_name }}</h2>
                    <p class="text-base text-white/75">{{ $guardian->cell_number ?: 'No cell number' }}</p>
                </div>
            </div>

            <div class="flex min-w-0 flex-1 flex-col gap-6 p-6 lg:p-8">
                <dl class="grid gap-3 sm:grid-cols-2">
                    <x-learner-info-item icon="document" label="ID number">
                        {{ $guardian->id_number ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="phone" label="Cell number">
                        {{ $guardian->cell_number ?: '-' }}
                    </x-learner-info-item>
                </dl>

                <div class="rounded-2xl border border-line bg-canvas/70 p-5">
                    <p class="flex items-center gap-2 text-base font-semibold text-navy">
                        <x-icon name="academic" class="h-5 w-5 text-navy/50" />
                        <span>Linked children</span>
                    </p>
                    <div class="mt-4 grid gap-4">
                        @forelse ($guardian->learners as $learner)
                            <div class="rounded-xl border border-line bg-white p-4">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <a href="{{ route('admin.learners.show', $learner) }}" class="ui-link font-display text-lg font-bold">{{ $learner->full_name }}</a>
                                        <p class="mt-1 text-base text-navy/60">
                                            {{ $learner->pivot?->relationship ?: 'Guardian' }}{{ $learner->pivot?->is_primary ? ' · Primary' : '' }}
                                            · {{ $learner->currentApplication()?->schoolClass?->name ?: 'No class assigned' }}
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <a href="{{ route('admin.invoices.index', ['learner_id' => $learner->id]) }}" class="ui-btn-secondary">Invoice</a>
                                        <a href="{{ route('admin.payments.index', ['learner_id' => $learner->id]) }}" class="ui-btn-secondary">Payment</a>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-base text-navy/60">No children linked.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mt-6 ui-card p-6">
        <h2 class="flex items-center gap-2 font-display text-xl font-bold">
            <x-icon name="banknotes" class="h-5 w-5 text-navy/50" />
            <span>Finance</span>
        </h2>
        <p class="mt-2 text-base text-navy/60">Family balance: N$ {{ $familyBalance }}</p>

        <h3 class="mt-6 flex items-center gap-2 font-display text-lg font-bold">
            <x-icon name="academic" class="h-5 w-5 text-navy/50" />
            <span>Linked children</span>
        </h3>
        <div class="mt-3 grid gap-4">
            @forelse ($guardian->learners as $learner)
                <div class="rounded-2xl border border-line bg-canvas/70 p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <a href="{{ route('admin.learners.show', $learner) }}" class="ui-link font-display text-lg font-bold">{{ $learner->full_name }}</a>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-base font-semibold">Balance: N$ {{ $learner->balance() }}</span>
                            <a href="{{ route('admin.invoices.index', ['learner_id' => $learner->id]) }}" class="ui-btn-secondary">Invoice</a>
                            <a href="{{ route('admin.payments.index', ['learner_id' => $learner->id]) }}" class="ui-btn-secondary">Payment</a>
                        </div>
                    </div>
                    <ul class="mt-3 space-y-1 text-base text-navy/70">
                        @forelse ($learner->invoices as $invoice)
                            <li><a href="{{ route('admin.invoices.show', $invoice) }}" class="ui-link">{{ $invoice->description }}</a> · N$ {{ $invoice->amount }} · {{ $invoice->status?->getLabel() }}</li>
                        @empty
                            <li>No invoices yet.</li>
                        @endforelse
                    </ul>
                </div>
            @empty
                <p class="text-base text-navy/60">No children linked.</p>
            @endforelse
        </div>

        <h3 class="mt-6 flex items-center gap-2 font-display text-lg font-bold">
            <x-icon name="credit-card" class="h-5 w-5 text-navy/50" />
            <span>Payments recorded for this guardian</span>
        </h3>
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
