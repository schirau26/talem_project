@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Settings</h1>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="ui-panel">
        @csrf
        @method('PUT')
        <div class="grid gap-4 md:grid-cols-2">
            <label class="flex flex-col gap-1 text-sm">
                <span>Site name</span>
                <input type="text" name="site_name" value="{{ old('site_name', $siteName) }}" required class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Support email</span>
                <input type="email" name="support_email" value="{{ old('support_email', $supportEmail) }}" class="ui-input">
            </label>
        </div>
        <div class="mt-6">
            <button type="submit" class="ui-btn-primary">Save settings</button>
        </div>
    </form>
@endsection
