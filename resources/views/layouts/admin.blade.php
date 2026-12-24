<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', 'Dashboard') - {{ $siteName }}</title>
        <link rel="icon" href="{{ asset('images/brand/favicon.png') }}">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-canvas text-navy antialiased">
        <div class="flex min-h-screen">
            <div class="fixed inset-0 z-30 hidden bg-navy/50 lg:hidden" data-sidebar-backdrop></div>

            <aside
                class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-navy-deep text-white shadow-xl transition duration-300 lg:static lg:translate-x-0"
                data-sidebar
            >
                <div class="border-b border-white/10 px-5 py-5">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                        <x-logo size="md" />
                        <span class="flex flex-col">
                            <span class="font-display text-sm font-bold leading-tight">{{ $siteName }}</span>
                            <span class="text-xs uppercase tracking-[0.16em] text-white/60">Staff admin</span>
                        </span>
                    </a>
                </div>

                <nav class="flex flex-1 flex-col gap-3 overflow-y-auto px-3 py-5 text-sm">
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="nav-link {{ request()->routeIs('admin.dashboard') ? 'nav-link-active border-l-2 border-brand-red' : 'border-l-2 border-transparent' }}"
                    >
                        <x-icon name="home" />
                        Dashboard
                    </a>

                    @foreach ($adminNavigation as $group)
                        <x-nav-group :group="$group" :open="\App\Support\AdminNavigation::groupIsActive($group)" />
                    @endforeach
                </nav>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-20 flex items-center justify-between border-b border-line bg-white/90 px-4 py-3 backdrop-blur lg:px-8">
                    <div class="flex items-center gap-3">
                        <button type="button" class="rounded-lg border border-line p-2 text-navy transition hover:bg-navy/5 lg:hidden" data-sidebar-open aria-label="Open menu">
                            <x-icon name="menu" />
                        </button>
                        <div>
                            <p class="text-sm font-semibold text-navy">{{ $adminSection['label'] }}</p>
                            <p class="text-xs text-navy/55">Signed in as {{ auth()->user()->name }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="ui-btn-secondary">
                            <x-icon name="logout" class="h-4 w-4" />
                            Sign out
                        </button>
                    </form>
                </header>

                <main class="flex-1 px-4 py-6 lg:px-8">
                    @unless (trim($__env->yieldContent('hideHero')) === 'true')
                        <x-page-hero
                            :title="$adminSection['label']"
                            :subtitle="trim($__env->yieldContent('heroSubtitle')) !== '' ? trim($__env->yieldContent('heroSubtitle')) : trim($__env->yieldContent('title', 'Dashboard'))"
                            :image="$adminSection['image']"
                            :icon="$adminSection['icon']"
                            :section="$siteName"
                        />
                    @endunless

                    @if (session('status'))
                        <x-alert>{{ session('status') }}</x-alert>
                    @endif

                    @if ($errors->any())
                        <x-alert tone="error">
                            <ul class="list-disc pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
        @stack('scripts')
    </body>
</html>
