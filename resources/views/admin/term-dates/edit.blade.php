@extends('layouts.admin')

@section('title', 'Edit '.$termDate->name)

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Edit {{ $termDate->name }}</h1>
    <form method="POST" action="{{ route('admin.term-dates.update', $termDate) }}" class="ui-panel">
        @csrf
        @method('PUT')
        @include('admin.term-dates._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Save changes</button>
            <a href="{{ route('admin.term-dates.show', $termDate) }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
