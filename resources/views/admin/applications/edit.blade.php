@extends('layouts.admin')

@section('title', 'Edit '.$application->application_number)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Edit {{ $application->application_number }}</h1>
            <p class="mt-1 text-sm text-navy/60">Update the learner, guardians, and agreement together.</p>
        </div>
        <a href="{{ route('admin.applications.show', $application) }}" class="ui-btn-secondary">View</a>
    </div>

    <form method="POST" action="{{ route('admin.applications.update', $application) }}" enctype="multipart/form-data" class="flex flex-col gap-6">
        @csrf
        @method('PUT')
        @include('admin.applications._form')
        <div class="flex gap-3">
            <button type="submit" class="ui-btn-primary">Save changes</button>
            <a href="{{ route('admin.applications.show', $application) }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
