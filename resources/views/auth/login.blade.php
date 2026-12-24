@extends('layouts.guest')

@section('title', 'Sign in - '.$siteName)

@section('content')
    <div class="grid min-h-screen lg:grid-cols-2">
        <section class="relative hidden overflow-hidden bg-navy text-white lg:flex lg:flex-col lg:justify-between">
            <img src="{{ asset('images/heroes/login.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-70">
            <div class="absolute inset-0 bg-gradient-to-br from-navy/90 via-navy/55 to-brand-red/35"></div>
            <div class="relative p-10">
                <x-logo size="lg" />
            </div>
            <div class="relative p-10">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-white/70">Staff admin</p>
                <h1 class="mt-3 max-w-md font-display text-4xl font-bold">Welcome back to {{ $siteName }}.</h1>
                <p class="mt-3 max-w-md text-sm text-white/80">Sign in to manage admissions, school lists, invoices, and payments.</p>
            </div>
        </section>

        <section class="flex items-center justify-center px-4 py-10">
            <div class="w-full max-w-md rounded-2xl border border-line bg-white p-8 shadow-sm">
                <div class="mb-6 flex items-center gap-3 lg:hidden">
                    <x-logo size="md" />
                    <div>
                        <p class="font-display text-lg font-bold">{{ $siteName }}</p>
                        <p class="text-sm text-navy/55">Staff admin</p>
                    </div>
                </div>
                <h2 class="font-display text-3xl font-bold">Sign in</h2>
                <p class="mt-2 text-sm text-navy/60">{{ $siteName }} staff admin</p>

                <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6 flex flex-col gap-4">
                    @csrf

                    <label class="flex flex-col gap-1 text-sm font-medium">
                        <span>Email address</span>
                        <input type="email" name="email" value="{{ old('email') }}" required autofocus class="ui-input">
                        @error('email')
                            <span class="text-brand-red">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="flex flex-col gap-1 text-sm font-medium">
                        <span>Password</span>
                        <input type="password" name="password" required class="ui-input">
                        @error('password')
                            <span class="text-brand-red">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="remember" value="1" class="rounded border-line text-brand-red focus:ring-brand-red">
                        <span>Remember me</span>
                    </label>

                    <button type="submit" class="ui-btn-primary w-full">Sign in</button>
                </form>
            </div>
        </section>
    </div>
@endsection
