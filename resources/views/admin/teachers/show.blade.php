@extends('layouts.admin')

@section('title', $teacher->full_name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $teacher->full_name }}</h1>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.teachers.index') }}" class="ui-btn-secondary">Back to teachers</a>
            <a href="{{ route('admin.teachers.edit', $teacher) }}" class="ui-btn-primary">Edit</a>
            <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" data-confirm="Delete this teacher?">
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
                    <span>Profile picture</span>
                </p>
                <x-teacher-profile-photo :teacher="$teacher" size="lg" :on-dark="true" />
                <div class="flex flex-col gap-2">
                    <h2 class="font-display text-2xl font-bold leading-tight">{{ $teacher->full_name }}</h2>
                    <p class="text-base text-white/75">{{ $teacher->is_active ? 'Active' : 'Inactive' }}</p>
                </div>
            </div>

            <div class="flex min-w-0 flex-1 flex-col gap-6 p-6 lg:p-8">
                <dl class="grid gap-3 sm:grid-cols-2">
                    <x-learner-info-item icon="document" label="Email">
                        {{ $teacher->email ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="phone" label="Phone">
                        {{ $teacher->phone ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="document" label="ID number">
                        {{ $teacher->id_number ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="academic" label="Qualification">
                        {{ $teacher->qualification ?: '-' }}
                    </x-learner-info-item>
                    <x-learner-info-item icon="check" label="Active">
                        {{ $teacher->is_active ? 'Yes' : 'No' }}
                    </x-learner-info-item>
                </dl>

                <div class="rounded-2xl border border-line bg-canvas/70 p-5">
                    <p class="flex items-center gap-2 text-base font-semibold text-navy">
                        <x-icon name="document" class="h-5 w-5 text-navy/50" />
                        <span>Attachments</span>
                    </p>
                    <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                        <x-learner-info-item icon="document" label="ID document">
                            @if (filled($teacher->id_document_path))
                                <a href="{{ route('admin.teachers.documents.id', $teacher) }}" class="ui-link">Download ID document</a>
                            @else
                                -
                            @endif
                        </x-learner-info-item>
                        <x-learner-info-item icon="academic" label="Qualification document">
                            @if (filled($teacher->qualification_document_path))
                                <a href="{{ route('admin.teachers.documents.qualification', $teacher) }}" class="ui-link">Download qualification document</a>
                            @else
                                -
                            @endif
                        </x-learner-info-item>
                    </dl>
                </div>
            </div>
        </div>
    </section>

    <section class="mt-6 ui-panel">
        <h2 class="font-display text-lg font-bold">Classes{{ $currentYear ? ' ('.$currentYear->name.')' : '' }}</h2>
        <p class="mt-1 text-sm text-navy/60">Assignments are changed on the school class page.</p>
        <ul class="mt-4 space-y-2 text-sm">
            @forelse ($assignedClasses as $schoolClass)
                <li>
                    <a href="{{ route('admin.school-classes.show', $schoolClass) }}" class="ui-link">{{ $schoolClass->name }}</a>
                </li>
            @empty
                <li class="text-navy/60">No classes assigned for the current academic year.</li>
            @endforelse
        </ul>
    </section>
@endsection
