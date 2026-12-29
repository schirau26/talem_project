@extends('layouts.admin')

@section('title', $termDate->name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $termDate->name }}</h1>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.term-dates.index') }}" class="ui-btn-secondary">Back to term dates</a>
            <a href="{{ route('admin.term-dates.edit', $termDate) }}" class="ui-btn-primary">Edit</a>
            <form method="POST" action="{{ route('admin.term-dates.destroy', $termDate) }}" data-confirm="Delete these term dates?">
                @csrf
                @method('DELETE')
                <button type="submit" class="ui-btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <section class="ui-panel">
        <dl class="grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">Academic year</dt><dd class="mt-1">{{ $termDate->academicYear?->name ?? '-' }}</dd></div>
            <div><dt class="text-navy/60">Starts on</dt><dd class="mt-1">{{ $termDate->starts_on?->format('M j, Y') ?? '-' }}</dd></div>
            <div><dt class="text-navy/60">Ends on</dt><dd class="mt-1">{{ $termDate->ends_on?->format('M j, Y') ?? '-' }}</dd></div>
        </dl>
    </section>
@endsection
