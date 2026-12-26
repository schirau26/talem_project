@extends('layouts.admin')

@section('title', 'Edit '.$learner->full_name)

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Edit {{ $learner->full_name }}</h1>
    <form method="POST" action="{{ route('admin.learners.update', $learner) }}" enctype="multipart/form-data" class="ui-panel">
        @csrf
        @method('PUT')
        @include('admin.learners._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Save changes</button>
            <a href="{{ route('admin.learners.show', $learner) }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
