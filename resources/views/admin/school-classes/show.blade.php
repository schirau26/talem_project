@extends('layouts.admin')

@section('title', $schoolClass->name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $schoolClass->name }}</h1>
        <div class="flex gap-3">
            <a href="{{ route('admin.school-classes.edit', $schoolClass) }}" class="ui-btn-primary">Edit</a>
            <form method="POST" action="{{ route('admin.school-classes.destroy', $schoolClass) }}" onsubmit="return confirm('Delete this school class?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ui-btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <section class="ui-panel">
        <dl class="grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">Sort order</dt><dd class="mt-1">{{ $schoolClass->sort_order }}</dd></div>
        </dl>
    </section>
@endsection
