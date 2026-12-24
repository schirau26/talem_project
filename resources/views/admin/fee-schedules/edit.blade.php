@extends('layouts.admin')

@section('title', 'Edit fee schedule')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Edit fee schedule</h1>
    <form method="POST" action="{{ route('admin.fee-schedules.update', $feeSchedule) }}" class="ui-panel">
        @csrf
        @method('PUT')
        @include('admin.fee-schedules._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Save changes</button>
            <a href="{{ route('admin.fee-schedules.show', $feeSchedule) }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
