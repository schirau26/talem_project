@extends('layouts.admin')

@section('title', $application->application_number)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">{{ $application->application_number }}</h1>
            <p class="mt-1 text-sm text-navy/60">{{ $application->learner?->full_name }}</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('admin.applications.edit', $application) }}" class="ui-btn-primary">Edit</a>
            <form method="POST" action="{{ route('admin.applications.destroy', $application) }}" onsubmit="return confirm('Delete this application? If this is the child\'s last application, the child will also be removed. A parent is removed only when they have no other child.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ui-btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <div class="flex flex-col gap-6">
        <section class="ui-panel">
            <h2 class="font-display text-lg font-bold">Application</h2>
            <dl class="mt-4 grid gap-4 md:grid-cols-2 text-sm">
                <div><dt class="text-navy/60">Status</dt><dd class="mt-1"><x-status-badge :tone="$application->status?->badgeTone() ?? 'navy'">{{ $application->status?->getLabel() }}</x-status-badge></dd></div>
                <div><dt class="text-navy/60">Academic year</dt><dd class="mt-1">{{ $application->academicYear?->name }}</dd></div>
                <div><dt class="text-navy/60">Class enrolment</dt><dd class="mt-1">{{ $application->schoolClass?->name }}</dd></div>
                <div><dt class="text-navy/60">Beginning</dt><dd class="mt-1">{{ $application->starts_on?->format('M j, Y') ?? '-' }}</dd></div>
                <div><dt class="text-navy/60">Re-registration</dt><dd class="mt-1">{{ $application->is_reregistration ? 'Yes' : 'No' }}</dd></div>
            </dl>
        </section>

        <section class="ui-panel">
            <h2 class="font-display text-lg font-bold">Learner information</h2>
            <dl class="mt-4 grid gap-4 md:grid-cols-2 text-sm">
                <div><dt class="text-navy/60">Learner</dt><dd class="mt-1">{{ $application->learner?->full_name }}</dd></div>
                <div><dt class="text-navy/60">Date of birth</dt><dd class="mt-1">{{ $application->learner?->date_of_birth?->format('M j, Y') }}</dd></div>
                <div><dt class="text-navy/60">Age</dt><dd class="mt-1">{{ $application->learner?->age ?? '-' }}</dd></div>
                <div><dt class="text-navy/60">Gender</dt><dd class="mt-1">{{ $application->learner?->gender?->getLabel() }}</dd></div>
                <div><dt class="text-navy/60">Nationality</dt><dd class="mt-1">{{ $application->learner?->nationality ?? '-' }}</dd></div>
                <div><dt class="text-navy/60">Home language</dt><dd class="mt-1">{{ $application->learner?->home_language ?? '-' }}</dd></div>
            </dl>
        </section>

        <section class="ui-panel">
            <h2 class="font-display text-lg font-bold">Guardians</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2 text-sm">
                @forelse ($application->learner?->guardians ?? [] as $guardian)
                    <div class="rounded-lg border border-line p-4">
                        <p class="font-medium">{{ $guardian->full_name }}</p>
                        <p class="mt-1 text-navy/60">{{ $guardian->pivot->relationship ?: 'Guardian' }}{{ $guardian->pivot->is_primary ? ' · Primary' : '' }}</p>
                        <p class="mt-1">{{ $guardian->cell_number ?: '-' }}</p>
                    </div>
                @empty
                    <p class="text-navy/60">No guardians linked.</p>
                @endforelse
            </div>
        </section>

        <section class="ui-panel">
            <h2 class="font-display text-lg font-bold">Medical information</h2>
            <dl class="mt-4 grid gap-4 text-sm">
                <div><dt class="text-navy/60">Health of the child</dt><dd class="mt-1">{{ $application->health_condition ?: '-' }}</dd></div>
                <div><dt class="text-navy/60">Emergency transport allowed</dt><dd class="mt-1">{{ $application->emergency_transport_allowed ? 'Yes' : 'No' }}</dd></div>
            </dl>
        </section>

        <section class="ui-panel">
            <h2 class="font-display text-lg font-bold">Financial agreement</h2>
            <dl class="mt-4 grid gap-4 md:grid-cols-2 text-sm">
                <div><dt class="text-navy/60">Payment method</dt><dd class="mt-1">{{ $application->financialAgreement?->payment_method?->getLabel() ?? '-' }}</dd></div>
                <div><dt class="text-navy/60">Amount</dt><dd class="mt-1">{{ $application->financialAgreement?->amount_per_month ? 'N$ '.$application->financialAgreement->amount_per_month : '-' }}</dd></div>
                <div><dt class="text-navy/60">Date of payment</dt><dd class="mt-1">{{ $application->financialAgreement?->payment_starts_on?->format('M j, Y') ?? '-' }}</dd></div>
            </dl>
        </section>

        <section class="ui-panel">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-display text-lg font-bold">Invoices and payments</h2>
                @if ($application->learner)
                    <a href="{{ route('admin.payments.create', ['learner_id' => $application->learner_id]) }}" class="text-sm ui-link">Record payment</a>
                @endif
            </div>
            <dl class="mt-4 grid gap-4 md:grid-cols-2 text-sm">
                <div><dt class="text-navy/60">Learner balance</dt><dd class="mt-1">N$ {{ $application->learner?->balance() ?? '0.00' }}</dd></div>
                <div><dt class="text-navy/60">Arrears</dt><dd class="mt-1">N$ {{ $application->learner?->arrearsAmount() ?? '0.00' }}</dd></div>
            </dl>
            <div class="mt-4 overflow-x-auto">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="py-2 font-medium">Invoice</th>
                            <th class="py-2 font-medium">Amount</th>
                            <th class="py-2 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($application->invoices as $invoice)
                            <tr>
                                <td class="py-2"><a href="{{ route('admin.invoices.show', $invoice) }}" class="ui-link">{{ $invoice->description }}</a></td>
                                <td class="py-2">N$ {{ $invoice->amount }}</td>
                                <td class="py-2"><x-status-badge :tone="$invoice->status?->badgeTone() ?? 'navy'">{{ $invoice->status?->getLabel() }}</x-status-badge></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-4 text-navy/60">No invoices yet. Invoices are created when the application is enrolled.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="ui-panel">
            <h2 class="font-display text-lg font-bold">Declaration</h2>
            <dl class="mt-4 grid gap-4 md:grid-cols-2 text-sm">
                <div><dt class="text-navy/60">Declaration accepted</dt><dd class="mt-1">{{ $application->declaration_accepted ? 'Yes' : 'No' }}</dd></div>
                <div><dt class="text-navy/60">Date signed</dt><dd class="mt-1">{{ $application->signed_on?->format('M j, Y') ?? '-' }}</dd></div>
                <div><dt class="text-navy/60">Signed by</dt><dd class="mt-1">{{ $application->signedByGuardian?->full_name ?? '-' }}</dd></div>
            </dl>
        </section>
    </div>
@endsection
