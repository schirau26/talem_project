@extends('layouts.admin')

@section('title', 'Edit '.$academicYear->name)

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Edit {{ $academicYear->name }}</h1>
    <form method="POST" action="{{ route('admin.academic-years.update', $academicYear) }}" class="ui-panel">
        @csrf
        @method('PUT')
        @include('admin.academic-years._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Save changes</button>
            <a href="{{ route('admin.academic-years.show', $academicYear) }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
