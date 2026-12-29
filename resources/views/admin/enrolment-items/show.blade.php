@extends('layouts.admin')

@section('title', $enrolmentItem->name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $enrolmentItem->name }}</h1>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.enrolment-items.index') }}" class="ui-btn-secondary">Back to list items</a>
            <a href="{{ route('admin.enrolment-items.edit', $enrolmentItem) }}" class="ui-btn-primary">Edit</a>
            <form method="POST" action="{{ route('admin.enrolment-items.destroy', $enrolmentItem) }}" data-confirm="Delete this list item?">
                @csrf
                @method('DELETE')
                <button type="submit" class="ui-btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <section class="ui-panel">
        <dl class="grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">Name</dt><dd class="mt-1">{{ $enrolmentItem->name }}</dd></div>
            <div><dt class="text-navy/60">Applies to</dt><dd class="mt-1">{{ $enrolmentItem->appliesToLabel() }}</dd></div>
            <div class="md:col-span-2"><dt class="text-navy/60">Description</dt><dd class="mt-1">{{ $enrolmentItem->description ?: '-' }}</dd></div>
        </dl>
    </section>
@endsection
