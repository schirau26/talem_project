@extends('layouts.admin')

@section('title', 'Edit '.$user->name)

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Edit {{ $user->name }}</h1>
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="ui-panel">
        @csrf
        @method('PUT')
        @include('admin.users._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Save changes</button>
            <a href="{{ route('admin.users.show', $user) }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
