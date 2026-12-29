@extends('layouts.admin')

@section('title', $user->name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $user->name }}</h1>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.users.index') }}" class="ui-btn-secondary">Back to users</a>
            <a href="{{ route('admin.users.edit', $user) }}" class="ui-btn-primary">Edit</a>
            @can('delete', $user)
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Delete this user?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ui-btn-danger">Delete</button>
                </form>
            @endcan
        </div>
    </div>

    <section class="ui-panel">
        <dl class="grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">Email address</dt><dd class="mt-1">{{ $user->email }}</dd></div>
            <div><dt class="text-navy/60">Email verified at</dt><dd class="mt-1">{{ $user->email_verified_at?->format('M j, Y H:i') ?? '-' }}</dd></div>
        </dl>
    </section>
@endsection
