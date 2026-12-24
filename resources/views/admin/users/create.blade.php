@extends('layouts.admin')

@section('title', 'New user')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">New user</h1>
    <form method="POST" action="{{ route('admin.users.store') }}" class="ui-panel">
        @csrf
        @include('admin.users._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Create user</button>
            <a href="{{ route('admin.users.index') }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
