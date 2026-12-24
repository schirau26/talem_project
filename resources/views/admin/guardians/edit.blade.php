@extends('layouts.admin')

@section('title', 'Edit '.$guardian->full_name)

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Edit {{ $guardian->full_name }}</h1>
    <form method="POST" action="{{ route('admin.guardians.update', $guardian) }}" class="ui-panel">
        @csrf
        @method('PUT')
        @include('admin.guardians._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Save changes</button>
            <a href="{{ route('admin.guardians.show', $guardian) }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
