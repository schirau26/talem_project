@extends('layouts.admin')

@section('title', 'Edit list item')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Edit {{ $enrolmentItem->name }}</h1>
    <form method="POST" action="{{ route('admin.enrolment-items.update', $enrolmentItem) }}" class="ui-panel">
        @csrf
        @method('PUT')
        @include('admin.enrolment-items._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Save changes</button>
            <a href="{{ route('admin.enrolment-items.show', $enrolmentItem) }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
