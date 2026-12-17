<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Prompt Library</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Browse reusable English and Bangla templates with auto-generated <code class="font-mono">@{{variable}}</code> forms, or save your own.</p>
        </div>
        <button type="button" wire:click="openCreate" class="btn-primary">+ New template</button>
    </div>

    <div class="grid gap-3 sm:grid-cols-4">
        <input type="search" wire:model.live.debounce.250ms="search" placeholder="Search templates…" class="input-field sm:col-span-2">
        <select wire:model.live="category" class="input-field">
            <option value="">All categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat }}">{{ $cat }}</option>
            @endforeach
        </select>
        <select wire:model.live="scope" class="input-field">
            <option value="all">All (System + Mine)</option>
            <option value="system">System library</option>
            <option value="mine">My templates</option>
        </select>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="space-y-2 lg:col-span-5">
            @forelse($templates as $tpl)
                <button
                    type="button"
                    wire:key="tpl-{{ $tpl->id }}"
                    wire:click="selectTemplate({{ $tpl->id }})"
                    @class([
                        'card block w-full p-4 text-left transition',
                        'ring-2 ring-indigo-600' => $selectedTemplate?->id === $tpl->id,
                        'hover:border-zinc-300 dark:hover:border-zinc-700' => $selectedTemplate?->id !== $tpl->id,
                    ])
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded bg-zinc-100 px-2 py-0.5 text-[11px] font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $tpl->category }}</span>
                        <span class="text-[11px] text-zinc-500">{{ $tpl->isSystem() ? 'System' : 'Personal' }}</span>
                    </div>
                    <h2 class="mt-2 font-semibold text-zinc-900 dark:text-white">{{ $tpl->title }}</h2>
                    <p class="mt-1 line-clamp-2 text-xs text-zinc-600 dark:text-zinc-400">{{ $tpl->body }}</p>
                </button>
            @empty
                <div class="card p-8 text-center text-sm text-zinc-500">No templates match your filter.</div>
            @endforelse
        </div>

        <div class="lg:col-span-7">
            @if($selectedTemplate)
                <div class="card sticky top-20 space-y-5 p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">{{ $selectedTemplate->category }}</span>
                            <h2 class="mt-2 text-xl font-bold text-zinc-900 dark:text-white">{{ $selectedTemplate->title }}</h2>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" wire:click="duplicateTemplate({{ $selectedTemplate->id }})" class="btn-secondary text-xs">Duplicate</button>
                            @can('update', $selectedTemplate)
                                <button type="button" wire:click="openEdit({{ $selectedTemplate->id }})" class="btn-secondary text-xs">Edit</button>
                            @endcan
                            @can('delete', $selectedTemplate)
                                <button type="button" wire:click="deleteTemplate({{ $selectedTemplate->id }})" wire:confirm="Delete this template?" class="btn-danger text-xs">Delete</button>
                            @endcan
                        </div>
                    </div>

                    @if(! empty($selectedTemplate->variables))
                        <div class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Fill variables</h3>
                            @foreach($selectedTemplate->variables as $var)
                                <div wire:key="var-{{ $selectedTemplate->id }}-{{ $var }}">
                                    <label class="block font-mono text-xs font-medium text-zinc-700 dark:text-zinc-300">{{ $var }}</label>
                                    <textarea wire:model.live="variableValues.{{ $var }}" rows="2" placeholder="Enter value for {{ $var }}" class="input-field mt-1 text-xs"></textarea>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Rendered prompt preview</h3>
                        <pre class="mt-2 max-h-64 overflow-y-auto whitespace-pre-wrap rounded-lg bg-zinc-100 p-3 font-mono text-xs text-zinc-800 dark:bg-zinc-950 dark:text-zinc-200">{{ $renderedPreview }}</pre>
                    </div>

                    <button type="button" wire:click="launchInPlayground" class="btn-primary w-full">Open in Playground</button>
                </div>
            @endif
        </div>
    </div>

    @if($showEditor)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="card w-full max-w-2xl p-6">
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white">{{ $editingId ? 'Edit template' : 'Create template' }}</h2>
                <form wire:submit="saveTemplate" class="mt-4 space-y-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Title</label>
                            <input type="text" wire:model="formTitle" required class="input-field mt-1">
                            @error('formTitle') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Category</label>
                            <input type="text" wire:model="formCategory" required class="input-field mt-1">
                            @error('formCategory') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Prompt body (use <code class="font-mono">@{{variable}}</code> placeholders)</label>
                        <textarea wire:model="formBody" rows="8" required class="input-field mt-1 font-mono text-xs"></textarea>
                        @error('formBody') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showEditor', false)" class="btn-secondary">Cancel</button>
                        <button type="submit" class="btn-primary">Save template</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
