@extends('layouts.admin')

@section('title', $application->application_number)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $application->application_number }}</h1>
        <div class="flex flex-wrap gap-3">
            <a href="{{ $application->isArchived() ? route('admin.archives.applications.index') : route('admin.applications.index') }}" class="ui-btn-secondary">Back to applications</a>
            @if ($application->learner)
                <a href="{{ route('admin.invoices.index', ['learner_id' => $application->learner_id]) }}" class="ui-btn-secondary">Invoice</a>
                <a href="{{ route('admin.invoices.index', ['learner_id' => $application->learner_id, 'overdue' => 1]) }}" class="ui-btn-secondary">Arrears</a>
                <a href="{{ route('admin.payments.index', ['learner_id' => $application->learner_id]) }}" class="ui-btn-secondary">Payment</a>
            @endif
            @unless ($application->isArchived())
                <a href="{{ route('admin.applications.edit', $application) }}" class="ui-btn-primary">Edit</a>
                <form method="POST" action="{{ route('admin.applications.destroy', $application) }}" data-confirm="Delete this application? If this is the child's last application, the child will also be removed. A parent is removed only when they have no other child.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ui-btn-danger">Delete</button>
                </form>
            @endunless
        </div>
    </div>

    <section class="ui-card overflow-hidden">
        <div class="flex flex-col lg:flex-row">
            <div class="flex flex-col items-center justify-center gap-4 bg-navy px-8 py-8 text-center text-white lg:w-80">
                <p class="flex items-center gap-2 text-sm font-medium tracking-wide text-white/70">
                    <x-icon name="clipboard" class="h-4 w-4" />
                    <span>Application</span>
                </p>
                <div class="flex h-40 w-40 items-center justify-center rounded-full bg-white/15 text-white/80 ring-4 ring-white/80 shadow-lg" role="img" aria-label="Stack of books representing applications">
                    <x-icon name="books" class="h-20 w-20" />
                </div>
                <div class="flex flex-col gap-2">
                    <h2 class="font-display text-2xl font-bold leading-tight">{{ $application->learner?->full_name ?: 'No learner linked' }}</h2>
                    <p class="text-base text-white/75">{{ $application->schoolClass?->name ?: 'No class assigned' }}</p>
                </div>
            </div>

            <div class="flex min-w-0 flex-1 flex-col gap-6 p-6 lg:p-8">
                <dl class="grid gap-3 sm:grid-cols-2">
                    <x-learner-info-item icon="clipboard" label="Application number">
                        {{ $application->application_number }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="calendar" label="Academic year">
                        {{ $application->academicYear?->name ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="academic" label="Class enrolment">
                        {{ $application->schoolClass?->name ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="calendar" label="Beginning">
                        {{ $application->starts_on?->format('M j, Y') ?? '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="check" label="Re-registration">
                        {{ $application->is_reregistration ? 'Yes' : 'No' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="user" label="Learner">
                        @if ($application->learner)
                            <a href="{{ route('admin.learners.show', $application->learner) }}" class="ui-link text-lg">{{ $application->learner->full_name }}</a>
                        @else
                            -
                        @endif
                    </x-learner-info-item>
                    <x-learner-info-item icon="calendar" label="Date of birth">
                        {{ $application->learner?->date_of_birth?->format('M j, Y') ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="user" label="Age">
                        {{ $application->learner?->age ?? '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="user" label="Gender">
                        {{ $application->learner?->gender?->getLabel() ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="globe" label="Nationality">
                        {{ $application->learner?->nationality ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="language" label="Home language">
                        {{ $application->learner?->home_language ?: '-' }}
                    </x-learner-info-item>
                </dl>
            </div>
        </div>
    </section>

    <div class="mt-6 flex flex-col gap-6">
        <section class="ui-card p-6">
            <h2 class="flex items-center gap-2 font-display text-xl font-bold">
                <x-icon name="users" class="h-5 w-5 text-navy/50" />
                <span>Guardians</span>
            </h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                @forelse ($application->learner?->guardians ?? [] as $guardian)
                    <div class="rounded-2xl border border-line bg-canvas/70 p-5">
                        <p class="font-display text-lg font-bold">
                            <a href="{{ route('admin.guardians.show', $guardian) }}" class="ui-link">{{ $guardian->full_name }}</a>
                        </p>
                        <dl class="mt-4 grid gap-3">
                            <x-learner-info-item icon="heart" label="Relationship">
                                {{ $guardian->pivot->relationship ?: 'Guardian' }}{{ $guardian->pivot->is_primary ? ' · Primary' : '' }}
                            </x-learner-info-item>
                            <x-learner-info-item icon="phone" label="Cell number">
                                {{ $guardian->cell_number ?: '-' }}
                            </x-learner-info-item>
                        </dl>
                    </div>
                @empty
                    <p class="text-base text-navy/60">No guardians linked.</p>
                @endforelse
            </div>
        </section>

        <section class="ui-card p-6">
            <h2 class="flex items-center gap-2 font-display text-xl font-bold">
                <x-icon name="heart" class="h-5 w-5 text-navy/50" />
                <span>Medical information</span>
            </h2>
            <dl class="mt-4 grid gap-3 md:grid-cols-2">
                <x-learner-info-item icon="exclaim" label="Health of the child">
                    {{ $application->health_condition ?: '-' }}
                </x-learner-info-item>
                <x-learner-info-item icon="check" label="Emergency transport allowed">
                    {{ $application->emergency_transport_allowed ? 'Yes' : 'No' }}
                </x-learner-info-item>
            </dl>
        </section>

        <section class="ui-card p-6">
            <h2 class="flex items-center gap-2 font-display text-xl font-bold">
                <x-icon name="banknotes" class="h-5 w-5 text-navy/50" />
                <span>Financial agreement</span>
            </h2>
            <dl class="mt-4 grid gap-3 md:grid-cols-2">
                <x-learner-info-item icon="credit-card" label="Payment method">
                    {{ $application->financialAgreement?->payment_method?->getLabel() ?? '-' }}
                </x-learner-info-item>
                <x-learner-info-item icon="banknotes" label="Amount">
                    {{ $application->financialAgreement?->amount_per_month ? 'N$ '.$application->financialAgreement->amount_per_month : '-' }}
                </x-learner-info-item>
                <x-learner-info-item icon="calendar" label="Date of payment">
                    {{ $application->financialAgreement?->payment_starts_on?->format('M j, Y') ?? '-' }}
                </x-learner-info-item>
            </dl>
        </section>

        <section class="ui-card p-6">
            <h2 class="flex items-center gap-2 font-display text-xl font-bold">
                <x-icon name="document" class="h-5 w-5 text-navy/50" />
                <span>Declaration</span>
            </h2>
            <dl class="mt-4 grid gap-3 md:grid-cols-2">
                <x-learner-info-item icon="check" label="Declaration accepted">
                    {{ $application->declaration_accepted ? 'Yes' : 'No' }}
                </x-learner-info-item>
                <x-learner-info-item icon="calendar" label="Date signed">
                    {{ $application->signed_on?->format('M j, Y') ?? '-' }}
                </x-learner-info-item>
                <x-learner-info-item icon="user" label="Signed by">
                    {{ $application->signedByGuardian?->full_name ?? '-' }}
                </x-learner-info-item>
            </dl>
        </section>

        <section class="ui-card p-6">
            <h2 class="flex items-center gap-2 font-display text-xl font-bold">
                <x-icon name="document" class="h-5 w-5 text-navy/50" />
                <span>Attachments</span>
            </h2>
            <dl class="mt-4 grid gap-3 md:grid-cols-2">
                <x-learner-info-item icon="document" label="Application form">
                    @if (filled($application->application_form_path))
                        <a href="{{ route('admin.applications.documents.application-form', $application) }}" class="ui-link">Download PDF</a>
                    @else
                        No file uploaded
                    @endif
                </x-learner-info-item>
                <x-learner-info-item icon="receipt" label="Finance agreement">
                    @if (filled($application->financial_agreement_path))
                        <a href="{{ route('admin.applications.documents.financial-agreement', $application) }}" class="ui-link">Download PDF</a>
                    @else
                        No file uploaded
                    @endif
                </x-learner-info-item>
                <x-learner-info-item icon="user" label="Parent ID">
                    @if (filled($application->parent_id_document_path))
                        <a href="{{ route('admin.applications.documents.parent-id', $application) }}" class="ui-link">Download</a>
                    @else
                        No file uploaded
                    @endif
                </x-learner-info-item>
                <x-learner-info-item icon="document" label="Child birth certificate">
                    @if (filled($application->birth_certificate_path))
                        <a href="{{ route('admin.applications.documents.birth-certificate', $application) }}" class="ui-link">Download</a>
                    @else
                        No file uploaded
                    @endif
                </x-learner-info-item>
            </dl>
        </section>
    </div>
@endsection
