@extends('layouts.admin')

@section('title', 'New teacher')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">New teacher</h1>
    <form method="POST" action="{{ route('admin.teachers.store') }}" enctype="multipart/form-data" class="ui-panel">
        @csrf
        @include('admin.teachers._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Create teacher</button>
            <a href="{{ route('admin.teachers.index') }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
