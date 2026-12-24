@extends('layouts.admin')

@section('title', 'New learner')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">New learner</h1>
    <form method="POST" action="{{ route('admin.learners.store') }}" class="ui-panel">
        @csrf
        @include('admin.learners._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Create learner</button>
            <a href="{{ route('admin.learners.index') }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
