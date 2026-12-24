@extends('layouts.admin')

@section('title', 'Edit '.$schoolClass->name)

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Edit {{ $schoolClass->name }}</h1>
    <form method="POST" action="{{ route('admin.school-classes.update', $schoolClass) }}" class="ui-panel">
        @csrf
        @method('PUT')
        @include('admin.school-classes._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Save changes</button>
            <a href="{{ route('admin.school-classes.show', $schoolClass) }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
