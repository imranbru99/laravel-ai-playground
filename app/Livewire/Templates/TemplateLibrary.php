<?php

namespace App\Livewire\Templates;

use App\Models\PromptTemplate;
use App\Models\Run;
use App\Models\User;
use App\Services\Templates\PromptTemplateRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Prompt Library')]
class TemplateLibrary extends Component
{
    public string $search = '';

    public string $category = '';

    public string $scope = 'all';

    public ?int $selectedTemplateId = null;

    /** @var array<string, string> */
    public array $variableValues = [];

    public bool $showEditor = false;

    public ?int $editingId = null;

    public string $formTitle = '';

    public string $formCategory = 'Laravel';

    public string $formBody = '';

    public function mount(): void
    {
        $fromRunId = request()->integer('from_run');

        if ($fromRunId > 0) {
            $run = Run::query()->find($fromRunId);

            if ($run instanceof Run && Gate::allows('view', $run)) {
                $this->showEditor = true;
                $this->formTitle = 'Saved from run #'.$run->id;
                $this->formCategory = 'Custom';
                $this->formBody = $run->prompt;
            }
        }
    }

    public function selectTemplate(int $id): void
    {
        $template = PromptTemplate::query()->findOrFail($id);
        Gate::authorize('view', $template);

        $this->selectedTemplateId = $template->id;
        $this->variableValues = [];

        foreach ($template->variables ?? [] as $var) {
            $this->variableValues[$var] = '';
        }
    }

    public function duplicateTemplate(int $id): void
    {
        /** @var User $user */
        $user = Auth::user();
        $source = PromptTemplate::query()->findOrFail($id);
        Gate::authorize('view', $source);

        $copy = PromptTemplate::create([
            'user_id' => $user->id,
            'category' => $source->category,
            'title' => $source->title.' (Copy)',
            'body' => $source->body,
            'is_public' => false,
        ]);

        $this->selectedTemplateId = $copy->id;
        session()->flash('status', 'Template duplicated to your personal library.');
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'formTitle', 'formBody']);
        $this->formCategory = 'Laravel';
        $this->showEditor = true;
    }

    public function openEdit(int $id): void
    {
        $template = PromptTemplate::query()->findOrFail($id);
        Gate::authorize('update', $template);

        $this->editingId = $template->id;
        $this->formTitle = $template->title;
        $this->formCategory = $template->category;
        $this->formBody = $template->body;
        $this->showEditor = true;
    }

    public function saveTemplate(): void
    {
        $this->validate([
            'formTitle' => ['required', 'string', 'max:180'],
            'formCategory' => ['required', 'string', 'max:60'],
            'formBody' => ['required', 'string', 'max:16000'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        if ($this->editingId !== null) {
            $template = PromptTemplate::query()->findOrFail($this->editingId);
            Gate::authorize('update', $template);
            $template->update([
                'title' => $this->formTitle,
                'category' => $this->formCategory,
                'body' => $this->formBody,
            ]);
            $this->selectedTemplateId = $template->id;
        } else {
            $created = PromptTemplate::create([
                'user_id' => $user->id,
                'title' => $this->formTitle,
                'category' => $this->formCategory,
                'body' => $this->formBody,
                'is_public' => false,
            ]);
            $this->selectedTemplateId = $created->id;
        }

        $this->showEditor = false;
        session()->flash('status', 'Prompt template saved.');
    }

    public function deleteTemplate(int $id): void
    {
        $template = PromptTemplate::query()->findOrFail($id);
        Gate::authorize('delete', $template);

        $template->delete();

        if ($this->selectedTemplateId === $id) {
            $this->selectedTemplateId = null;
        }
    }

    public function launchInPlayground(): mixed
    {
        if ($this->selectedTemplateId === null) {
            return null;
        }

        $template = PromptTemplate::query()->findOrFail($this->selectedTemplateId);
        Gate::authorize('view', $template);

        $rendered = PromptTemplateRenderer::render($template->body, $this->variableValues);

        return redirect()->route('playground', ['prompt' => $rendered]);
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $query = PromptTemplate::query()
            ->where(function ($q) use ($user): void {
                if ($this->scope === 'mine') {
                    $q->where('user_id', $user->id);
                } elseif ($this->scope === 'system') {
                    $q->whereNull('user_id')->where('is_public', true);
                } else {
                    $q->where('user_id', $user->id)
                        ->orWhere(fn ($sub) => $sub->whereNull('user_id')->where('is_public', true));
                }
            })
            ->when($this->category !== '', fn ($q) => $q->where('category', $this->category))
            ->when(trim($this->search) !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)->orWhere('body', 'like', $term));
            })
            ->orderByRaw('user_id IS NULL ASC')
            ->orderBy('category')
            ->orderBy('title');

        $templates = $query->get();

        $categories = PromptTemplate::query()
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('is_public', true))
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $selectedTemplate = $this->selectedTemplateId
            ? PromptTemplate::query()->find($this->selectedTemplateId)
            : $templates->first();

        $renderedPreview = $selectedTemplate instanceof PromptTemplate
            ? PromptTemplateRenderer::render($selectedTemplate->body, $this->variableValues)
            : '';

        return view('livewire.templates.template-library', [
            'templates' => $templates,
            'categories' => $categories,
            'selectedTemplate' => $selectedTemplate,
            'renderedPreview' => $renderedPreview,
        ]);
    }
}
