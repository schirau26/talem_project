@extends('layouts.admin')

@section('title', 'New fee schedule')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">New fee schedule</h1>
    <form method="POST" action="{{ route('admin.fee-schedules.store') }}" class="ui-panel">
        @csrf
        @include('admin.fee-schedules._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Create fee schedule</button>
            <a href="{{ route('admin.fee-schedules.index') }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
