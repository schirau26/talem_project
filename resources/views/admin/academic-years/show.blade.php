@extends('layouts.admin')

@section('title', $academicYear->name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $academicYear->name }}</h1>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.academic-years.index') }}" class="ui-btn-secondary">Back to academic years</a>
            <a href="{{ route('admin.academic-years.edit', $academicYear) }}" class="ui-btn-primary">Edit</a>
            <form method="POST" action="{{ route('admin.academic-years.destroy', $academicYear) }}" data-confirm="Delete this academic year?">
                @csrf
                @method('DELETE')
                <button type="submit" class="ui-btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <section class="ui-panel">
        <dl class="grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">Starts on</dt><dd class="mt-1">{{ $academicYear->starts_on?->format('M j, Y') ?? '-' }}</dd></div>
            <div><dt class="text-navy/60">Ends on</dt><dd class="mt-1">{{ $academicYear->ends_on?->format('M j, Y') ?? '-' }}</dd></div>
            <div><dt class="text-navy/60">Current year</dt><dd class="mt-1">{{ $academicYear->is_current ? 'Yes' : 'No' }}</dd></div>
        </dl>
    </section>
@endsection
