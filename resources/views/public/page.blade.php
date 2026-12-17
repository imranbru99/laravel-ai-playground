<x-layouts.public
    :title="$page->title"
    :description="$page->meta_description ?: $page->title"
>
    <article class="mx-auto max-w-3xl px-4 py-16 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">{{ $page->title }}</h1>
        <div class="prose prose-zinc dark:prose-invert mt-8 max-w-none leading-relaxed">
            {!! $renderedBody !!}
        </div>
    </article>
</x-layouts.public>
