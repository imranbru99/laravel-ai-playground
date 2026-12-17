<x-layouts.public :title="$code.' — '.$title" :noindex="true">
    <div class="mx-auto max-w-xl px-4 py-24 text-center sm:px-6">
        <p class="font-mono text-sm font-semibold text-indigo-600 dark:text-indigo-400">HTTP {{ $code }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ $title }}</h1>
        <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $message }}</p>
        <div class="mt-8 flex justify-center gap-3">
            <a href="{{ route('home') }}" class="btn-primary">Return Home</a>
            @auth
                <a href="{{ route('dashboard') }}" class="btn-secondary">Dashboard</a>
            @endauth
        </div>
    </div>
</x-layouts.public>
