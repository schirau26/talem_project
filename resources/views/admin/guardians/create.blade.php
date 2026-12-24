@extends('layouts.admin')

@section('title', 'New guardian')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">New guardian</h1>
    <form method="POST" action="{{ route('admin.guardians.store') }}" class="ui-panel">
        @csrf
        @include('admin.guardians._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Create guardian</button>
            <a href="{{ route('admin.guardians.index') }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
