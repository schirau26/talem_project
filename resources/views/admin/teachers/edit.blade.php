@extends('layouts.admin')

@section('title', 'Edit '.$teacher->full_name)

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Edit {{ $teacher->full_name }}</h1>
    <form method="POST" action="{{ route('admin.teachers.update', $teacher) }}" enctype="multipart/form-data" class="ui-panel">
        @csrf
        @method('PUT')
        @include('admin.teachers._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Save changes</button>
            <a href="{{ route('admin.teachers.show', $teacher) }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
