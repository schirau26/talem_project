@extends('layouts.guest')

@section('title', $siteName)

@section('content')
    <header class="border-b border-line bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center gap-3 text-navy">
                <x-logo size="md" />
                <span class="flex flex-col">
                    <span class="font-display text-lg font-bold">{{ $siteName }}</span>
                    <span class="text-xs uppercase tracking-[0.18em] text-navy/55">TOFVC</span>
                </span>
            </a>
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="ui-btn-primary">Dashboard</a>
                @else
                    <a href="{{ route('admin.login') }}" class="ui-btn-primary">
                        <x-icon name="user" class="h-4 w-4" />
                        Staff sign in
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto flex max-w-6xl flex-col gap-10 px-4 py-8 lg:px-8">
        <x-slider :slides="[
            [
                'image' => 'images/heroes/home.jpg',
                'eyebrow' => 'Welcome',
                'title' => 'A calm place to run admissions, enrolment, and fees.',
                'text' => 'Talem Junior School staff can capture applications, track school lists, and follow every payment from one desk.',
            ],
            [
                'image' => 'images/heroes/admissions.jpg',
                'eyebrow' => 'Admissions',
                'title' => 'Keep every application, learner, and guardian in one record.',
                'text' => 'Search a child, open the form, and see class, year, and signed declaration details without hunting through paper files.',
            ],
            [
                'image' => 'images/heroes/finance.jpg',
                'eyebrow' => 'Finance',
                'title' => 'See collections, outstanding balances, and arrears at a glance.',
                'text' => 'Record cash, EFT, and card payments, then follow unpaid invoices before they become overdue.',
            ],
        ]" />

        <section class="grid gap-4 md:grid-cols-3">
            <article class="ui-card p-6">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-navy text-white">
                    <x-icon name="clipboard" />
                </span>
                <h2 class="mt-4 font-display text-xl font-bold">Admissions</h2>
                <p class="mt-2 text-sm text-navy/65">Capture new applications, re-registrations, learners, guardians, and class placement.</p>
            </article>
            <article class="ui-card p-6">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-brand-red text-white">
                    <x-icon name="bag" />
                </span>
                <h2 class="mt-4 font-display text-xl font-bold">Enrolment lists</h2>
                <p class="mt-2 text-sm text-navy/65">Track paid fees, received items, and outstanding school-list requirements for each child.</p>
            </article>
            <article class="ui-card p-6">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-navy-soft text-white">
                    <x-icon name="banknotes" />
                </span>
                <h2 class="mt-4 font-display text-xl font-bold">School finance</h2>
                <p class="mt-2 text-sm text-navy/65">Issue invoices from fee schedules, record payments, and review monthly collections.</p>
            </article>
        </section>
    </main>

    <footer class="border-t border-line bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-5 text-sm text-navy/60 lg:px-8">
            <p>{{ $siteName }} staff system</p>
            <a href="{{ route('admin.login') }}" class="ui-link">Staff sign in</a>
        </div>
    </footer>
@endsection
