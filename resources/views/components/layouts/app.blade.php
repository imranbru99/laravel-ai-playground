@props([
    'title' => 'Dashboard',
    'fullBleed' => false,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name', 'Laravel AI Playground') }}</title>
    <script>
        (function () {
            const stored = localStorage.getItem('theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (stored === 'dark' || (!stored && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    {{ $head ?? '' }}
</head>
<body class="min-h-full bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100" x-data="{ mobileNavOpen: false }">
    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-40 border-b border-zinc-200 bg-white/95 backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/95">
            <div class="flex h-14 items-center justify-between px-4 sm:px-6">
                <div class="flex items-center gap-4">
                    <button
                        type="button"
                        @click="mobileNavOpen = !mobileNavOpen"
                        aria-label="Toggle navigation"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-zinc-200 text-zinc-600 lg:hidden dark:border-zinc-800 dark:text-zinc-300"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>

                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold tracking-tight text-zinc-900 dark:text-white">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-md bg-indigo-600 font-mono text-xs font-bold text-white">AI</span>
                        <span class="hidden sm:inline">{{ config('app.name', 'Laravel AI Playground') }}</span>
                    </a>

                    <nav class="hidden items-center gap-1 lg:flex" aria-label="Workspace">
                        <a href="{{ route('dashboard') }}" @class([
                            'rounded-lg px-3 py-1.5 text-sm font-medium transition',
                            'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' => request()->routeIs('dashboard'),
                            'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-white' => ! request()->routeIs('dashboard'),
                        ])>Dashboard</a>

                        @if(Route::has('playground'))
                            <a href="{{ route('playground') }}" @class([
                                'rounded-lg px-3 py-1.5 text-sm font-medium transition',
                                'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' => request()->routeIs('playground*'),
                                'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-white' => ! request()->routeIs('playground*'),
                            ])>Playground</a>
                        @endif

                        @if(Route::has('compare'))
                            <a href="{{ route('compare') }}" @class([
                                'rounded-lg px-3 py-1.5 text-sm font-medium transition',
                                'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' => request()->routeIs('compare*'),
                                'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-white' => ! request()->routeIs('compare*'),
                            ])>Compare</a>
                        @endif

                        @if(Route::has('labs.index'))
                            <a href="{{ route('labs.index') }}" @class([
                                'rounded-lg px-3 py-1.5 text-sm font-medium transition',
                                'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' => request()->routeIs('labs*'),
                                'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-white' => ! request()->routeIs('labs*'),
                            ])>Labs</a>
                        @endif

                        @if(Route::has('templates.index'))
                            <a href="{{ route('templates.index') }}" @class([
                                'rounded-lg px-3 py-1.5 text-sm font-medium transition',
                                'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' => request()->routeIs('templates*'),
                                'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-white' => ! request()->routeIs('templates*'),
                            ])>Templates</a>
                        @endif

                        @if(Route::has('history.index'))
                            <a href="{{ route('history.index') }}" @class([
                                'rounded-lg px-3 py-1.5 text-sm font-medium transition',
                                'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' => request()->routeIs('history*'),
                                'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-white' => ! request()->routeIs('history*'),
                            ])>History</a>
                        @endif

                        @if(Route::has('keys.index'))
                            <a href="{{ route('keys.index') }}" @class([
                                'rounded-lg px-3 py-1.5 text-sm font-medium transition',
                                'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' => request()->routeIs('keys*'),
                                'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-white' => ! request()->routeIs('keys*'),
                            ])>API Keys</a>
                        @endif
                    </nav>
                </div>

                <div class="flex items-center gap-2">
                    @if(auth()->user()?->isAdmin())
                        <a href="/admin" class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-900 dark:bg-indigo-950/60 dark:text-indigo-300">
                            Admin
                        </a>
                    @endif

                    <button
                        type="button"
                        onclick="toggleTheme()"
                        aria-label="Toggle dark mode"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 text-zinc-600 hover:bg-zinc-100 dark:border-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-900"
                    >
                        <svg class="hidden h-4 w-4 dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                        </svg>
                        <svg class="block h-4 w-4 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                        </svg>
                    </button>

                    <a href="{{ route('profile.edit') }}" class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-900">
                        {{ auth()->user()?->name }}
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-white">
                            Log out
                        </button>
                    </form>
                </div>
            </div>

            <div x-show="mobileNavOpen" x-cloak class="border-t border-zinc-200 bg-white px-4 py-3 lg:hidden dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex flex-col gap-1">
                    <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-900">Dashboard</a>
                    @if(Route::has('playground'))
                        <a href="{{ route('playground') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-900">Playground</a>
                    @endif
                    @if(Route::has('compare'))
                        <a href="{{ route('compare') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-900">Compare</a>
                    @endif
                    @if(Route::has('labs.index'))
                        <a href="{{ route('labs.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-900">Labs</a>
                    @endif
                    @if(Route::has('templates.index'))
                        <a href="{{ route('templates.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-900">Templates</a>
                    @endif
                    @if(Route::has('history.index'))
                        <a href="{{ route('history.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-900">History</a>
                    @endif
                    @if(Route::has('keys.index'))
                        <a href="{{ route('keys.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-900">API Keys</a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-900">Profile & Security</a>
                </div>
            </div>
        </header>

        <main @class([
            'flex-1',
            'mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8' => ! $fullBleed,
        ])>
            @if(session('status'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    @livewireScripts
    {{ $scripts ?? '' }}
</body>
</html>
