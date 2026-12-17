<x-layouts.public title="Public Prompt Templates" description="Browse curated English and Bangla prompt templates for Laravel, coding, writing, marketing, and structured data extraction.">
    <div class="mx-auto max-w-7xl space-y-8 px-4 py-16 sm:px-6 lg:px-8">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">Prompt Template Library</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">Curated English and Bangla prompts with <code class="font-mono">@{{variable}}</code> placeholders ready to open in the playground.</p>
        </div>

        <form method="GET" action="{{ route('public.templates') }}" class="flex flex-col gap-3 sm:flex-row">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search templates…" class="input-field flex-1">
            <select name="category" class="input-field sm:w-56">
                <option value="">All categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" @selected($activeCategory === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary">Filter</button>
        </form>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach($templates as $tpl)
                <article class="card flex flex-col p-5">
                    <span class="w-fit rounded bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $tpl->category }}</span>
                    <h2 class="mt-3 text-base font-semibold text-zinc-900 dark:text-white">{{ $tpl->title }}</h2>
                    <p class="mt-2 flex-1 whitespace-pre-wrap font-mono text-xs text-zinc-600 dark:text-zinc-400">{{ \Illuminate\Support\Str::limit($tpl->body, 180) }}</p>
                    <div class="mt-4 pt-3 border-t border-zinc-200 dark:border-zinc-800">
                        <a href="{{ auth()->check() ? route('templates.index') : route('register') }}" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                            Use template →
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div>{{ $templates->links() }}</div>
    </div>
</x-layouts.public>
