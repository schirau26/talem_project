@extends('layouts.admin')

@section('title', $learner->full_name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $learner->full_name }}</h1>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.learners.index') }}" class="ui-btn-secondary">Back to learners</a>
            <a href="{{ route('admin.invoices.index', ['learner_id' => $learner->id]) }}" class="ui-btn-secondary">Invoice</a>
            <a href="{{ route('admin.invoices.index', ['learner_id' => $learner->id, 'overdue' => 1]) }}" class="ui-btn-secondary">Arrears</a>
            @if ($hasArrears)
                <a href="{{ route('admin.learners.arrears', $learner) }}" class="ui-btn-secondary">Download arrears</a>
            @endif
            <a href="{{ route('admin.payments.index', ['learner_id' => $learner->id]) }}" class="ui-btn-secondary">Payment</a>
            <a href="{{ route('admin.payments.create', ['learner_id' => $learner->id]) }}" class="ui-btn-primary">Record payment</a>
            <a href="{{ route('admin.learners.edit', $learner) }}" class="ui-btn-secondary">Edit</a>
            <form method="POST" action="{{ route('admin.learners.destroy', $learner) }}" data-confirm="Delete the application to remove this child.">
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
                    <x-icon name="user" class="h-4 w-4" />
                    <span>Profile photo</span>
                </p>
                <x-learner-passport-photo :learner="$learner" size="lg" :on-dark="true" />
                <div class="flex flex-col gap-2">
                    <h2 class="font-display text-2xl font-bold leading-tight">{{ $learner->full_name }}</h2>
                    <p class="text-base text-white/75">{{ $learner->student_number ?: 'No student number' }}</p>
                    <p class="text-base text-white/75">{{ $currentApplication?->schoolClass?->name ?: 'No class assigned' }}</p>
                </div>
            </div>

            <div class="flex min-w-0 flex-1 flex-col gap-6 p-6 lg:p-8">
                <dl class="grid gap-3 sm:grid-cols-2">
                    <x-learner-info-item icon="calendar" label="Date of birth">
                        {{ $learner->date_of_birth?->format('M j, Y') }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="user" label="Age">
                        {{ $learner->age ?? '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="user" label="Gender">
                        {{ $learner->gender?->getLabel() }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="globe" label="Nationality">
                        {{ $learner->nationality ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="language" label="Home language">
                        {{ $learner->home_language ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="academic" label="Class type">
                        {{ $currentApplication?->schoolClass?->name ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="clipboard" label="Student number">
                        {{ $learner->student_number ?: '-' }}
                    </x-learner-info-item>
                </dl>

                <div class="rounded-2xl border border-line bg-canvas/70 p-5">
                    <p class="flex items-center gap-2 text-base font-semibold text-navy">
                        <x-icon name="users" class="h-5 w-5 text-navy/50" />
                        <span>Primary parent</span>
                    </p>
                    @if ($primaryGuardian)
                        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                            <x-learner-info-item icon="user" label="Name">
                                <a href="{{ route('admin.guardians.show', $primaryGuardian) }}" class="ui-link text-lg">{{ $primaryGuardian->full_name }}</a>
                            </x-learner-info-item>
                            <x-learner-info-item icon="heart" label="Relationship">
                                {{ $primaryGuardian->pivot?->relationship ?: 'Guardian' }}
                            </x-learner-info-item>
                            <x-learner-info-item icon="phone" label="Cell number">
                                {{ $primaryGuardian->cell_number ?: '-' }}
                            </x-learner-info-item>
                        </dl>
                    @else
                        <p class="mt-3 text-base text-navy/60">No primary parent linked.</p>
                    @endif
                </div>
            </div>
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
                $application = $yearItems->first()?->application;
                $sortedItems = $yearItems->sortBy([
                    fn ($item) => $item->enrolmentItem?->sort_order ?? 0,
                    fn ($item) => $item->enrolmentItem?->name ?? '',
                ]);
                $doneItems = $sortedItems->filter(fn ($item) => $item->status?->isComplete());
                $notDoneItems = $sortedItems->reject(fn ($item) => $item->status?->isComplete());
            @endphp
            <div class="mt-4 flex flex-col gap-2 text-sm sm:flex-row sm:items-center sm:justify-between">
                <p>
                    {{ $yearItems->first()?->academicYear?->name }}:
                    {{ $doneItems->count() }} / {{ $yearItems->count() }} done
                </p>
                @if ($application)
                    <a href="{{ route('admin.school-lists.show', $application) }}" class="ui-link">Open checklist</a>
                @endif
            </div>

            <h3 class="mt-4 font-medium">Done</h3>
            <ul class="mt-2 space-y-2 text-sm">
                @forelse ($doneItems as $item)
                    <li class="flex items-start gap-2">
                        <x-icon name="check" class="mt-0.5 h-4 w-4 text-emerald-600" />
                        <span>{{ $item->enrolmentItem?->name }}</span>
                    </li>
                @empty
                    <li class="text-navy/60">None</li>
                @endforelse
            </ul>

            <h3 class="mt-4 font-medium">Not Done</h3>
            <ul class="mt-2 space-y-2 text-sm">
                @forelse ($notDoneItems as $item)
                    <li class="flex items-start gap-2">
                        <x-icon name="close" class="mt-0.5 h-4 w-4 text-brand-red" />
                        <span>{{ $item->enrolmentItem?->name }}</span>
                    </li>
                @empty
                    <li class="text-navy/60">None</li>
                @endforelse
            </ul>
        @empty
            <p class="mt-4 text-sm text-navy/60">No school list yet. A list is created when the child is enrolled.</p>
        @endforelse
    </section>
@endsection
