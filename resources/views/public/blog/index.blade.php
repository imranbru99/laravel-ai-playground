<x-layouts.public title="Blog" description="Engineering articles on Laravel AI SDK, multi-provider streaming, prompt engineering, and production AI cost control.">
    <div class="mx-auto max-w-4xl space-y-8 px-4 py-16 sm:px-6 lg:px-8">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">Blog</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">Practical notes on building production AI applications with Laravel.</p>
        </div>

        <div class="space-y-4">
            @forelse($posts as $post)
                <article class="card p-6">
                    <p class="font-mono text-xs text-zinc-500">{{ $post->published_at?->format('Y-m-d') }}</p>
                    <h2 class="mt-2 text-xl font-bold text-zinc-900 dark:text-white">
                        <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">{{ $post->title }}</a>
                    </h2>
                    @if($post->excerpt)
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $post->excerpt }}</p>
                    @endif
                    <a href="{{ route('blog.show', $post->slug) }}" class="mt-4 inline-block text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Read article →</a>
                </article>
            @empty
                <div class="card p-8 text-center text-sm text-zinc-500">No published posts yet.</div>
            @endforelse
        </div>

        <div>{{ $posts->links() }}</div>
    </div>
</x-layouts.public>
