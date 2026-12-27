@extends('layouts.admin')

@section('title', 'Users')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Users</h1>
            <p class="mt-1 text-sm text-navy/60">Staff accounts that can sign in.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="ui-btn-primary">New user</a>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 flex gap-3">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name or email" class="w-full max-w-md ui-input">
        <button type="submit" class="ui-btn-secondary">Search</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Name</th>
                    <th class="px-4 py-3 font-medium">Email address</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr
                        data-row-href="{{ route('admin.users.show', $user) }}"
                        tabindex="0"
                        aria-label="Open {{ $user->name }}"
                    >
                        <td class="px-4 py-3"><a href="{{ route('admin.users.show', $user) }}" class="ui-link">{{ $user->name }}</a></td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.users.edit', $user) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-8 text-center text-navy/60">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
