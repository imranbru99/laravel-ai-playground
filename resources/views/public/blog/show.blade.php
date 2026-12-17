<x-layouts.public
    :title="$post->title"
    :description="$post->meta_description ?: ($post->excerpt ?: $post->title)"
    :jsonLd="$jsonLd"
>
    <article class="mx-auto max-w-3xl px-4 py-16 sm:px-6 lg:px-8">
        <a href="{{ route('blog.index') }}" class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">← Back to Blog</a>
        <p class="mt-4 font-mono text-xs text-zinc-500">{{ $post->published_at?->format('F j, Y') }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">{{ $post->title }}</h1>

        <div class="prose prose-zinc dark:prose-invert mt-8 max-w-none leading-relaxed">
            {!! $renderedBody !!}
        </div>
    </article>
</x-layouts.public>
