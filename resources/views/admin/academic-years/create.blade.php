@extends('layouts.admin')

@section('title', 'New academic year')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">New academic year</h1>
    <form method="POST" action="{{ route('admin.academic-years.store') }}" class="ui-panel">
        @csrf
        @include('admin.academic-years._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Create academic year</button>
            <a href="{{ route('admin.academic-years.index') }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
