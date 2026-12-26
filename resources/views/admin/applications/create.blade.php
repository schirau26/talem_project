@extends('layouts.admin')

@section('title', 'New application')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">New application</h1>
        <p class="mt-1 text-sm text-navy/60">Capture the 2027 application form.</p>
    </div>

    <form method="POST" action="{{ route('admin.applications.store') }}" enctype="multipart/form-data" class="flex flex-col gap-6">
        @csrf
        @include('admin.applications._form')
        <div class="flex gap-3">
            <button type="submit" class="ui-btn-primary">Create application</button>
            <a href="{{ route('admin.applications.index') }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
