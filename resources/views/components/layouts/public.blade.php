@props([
    'title' => null,
    'description' => 'Test, compare, and learn OpenAI, Anthropic Claude, and Google Gemini through Laravel.',
    'canonical' => null,
    'noindex' => false,
    'jsonLd' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if($noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif
    <title>{{ $title ? $title.' — '.config('app.name', 'Laravel AI Playground') : config('app.name', 'Laravel AI Playground') }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $title ? $title.' — '.config('app.name', 'Laravel AI Playground') : config('app.name', 'Laravel AI Playground') }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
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
    @if($jsonLd)
        <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
    {{ $head ?? '' }}
</head>
<body class="flex min-h-full flex-col bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
    <header class="sticky top-0 z-40 border-b border-zinc-200/80 bg-white/90 backdrop-blur dark:border-zinc-800/80 dark:bg-zinc-950/90">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-6">
                <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold tracking-tight text-zinc-900 dark:text-white">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 font-mono text-sm font-bold text-white">AI</span>
                    <span>{{ config('app.name', 'Laravel AI Playground') }}</span>
                </a>
                <nav class="hidden items-center gap-5 text-sm font-medium text-zinc-600 md:flex dark:text-zinc-300" aria-label="Primary">
                    @if(Route::has('features'))
                        <a href="{{ route('features') }}" class="transition hover:text-indigo-600 dark:hover:text-indigo-400">Features</a>
                    @endif
                    @if(Route::has('models.index'))
                        <a href="{{ route('models.index') }}" class="transition hover:text-indigo-600 dark:hover:text-indigo-400">Models</a>
                    @endif
                    @if(Route::has('public.compare'))
                        <a href="{{ route('public.compare') }}" class="transition hover:text-indigo-600 dark:hover:text-indigo-400">Compare</a>
                    @endif
                    @if(Route::has('public.templates'))
                        <a href="{{ route('public.templates') }}" class="transition hover:text-indigo-600 dark:hover:text-indigo-400">Templates</a>
                    @endif
                    @if(Route::has('docs'))
                        <a href="{{ route('docs') }}" class="transition hover:text-indigo-600 dark:hover:text-indigo-400">Docs</a>
                    @endif
                    @if(Route::has('blog.index'))
                        <a href="{{ route('blog.index') }}" class="transition hover:text-indigo-600 dark:hover:text-indigo-400">Blog</a>
                    @endif
                </nav>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <button
                    type="button"
                    onclick="toggleTheme()"
                    aria-label="Toggle dark mode"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-zinc-200 text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-900"
                >
                    <svg class="hidden h-4 w-4 dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                    </svg>
                    <svg class="block h-4 w-4 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                    </svg>
                </button>

                @auth
                    <a href="{{ route('dashboard') }}" class="btn-primary">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn-secondary">Log in</a>
                    <a href="{{ route('register') }}" class="btn-primary">Get started</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if(session('status'))
            <div class="mx-auto mt-4 max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="border-t border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-8 text-sm text-zinc-600 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8 dark:text-zinc-400">
            <div>
                <p class="font-medium text-zinc-800 dark:text-zinc-200">{{ config('app.name', 'Laravel AI Playground') }}</p>
                <p class="mt-1 text-xs">Independent developer tool built with Laravel. Not affiliated with OpenAI, Anthropic, or Google.</p>
            </div>
            <div class="flex flex-wrap items-center gap-4 text-xs">
                @if(Route::has('about'))
                    <a href="{{ route('about') }}" class="hover:text-zinc-900 dark:hover:text-white">About</a>
                @endif
                @if(Route::has('contact.show'))
                    <a href="{{ route('contact.show') }}" class="hover:text-zinc-900 dark:hover:text-white">Contact</a>
                @endif
                @if(Route::has('privacy'))
                    <a href="{{ route('privacy') }}" class="hover:text-zinc-900 dark:hover:text-white">Privacy</a>
                @endif
                @if(Route::has('terms'))
                    <a href="{{ route('terms') }}" class="hover:text-zinc-900 dark:hover:text-white">Terms</a>
                @endif
            </div>
        </div>
    </footer>
</body>
</html>
