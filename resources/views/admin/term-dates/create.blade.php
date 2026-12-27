@extends('layouts.admin')

@section('title', 'New term dates')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">New term dates</h1>
    <form method="POST" action="{{ route('admin.term-dates.store') }}" class="ui-panel">
        @csrf
        @include('admin.term-dates._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Create term dates</button>
            <a href="{{ route('admin.term-dates.index') }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
