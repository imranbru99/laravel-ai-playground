<?php

namespace App\Livewire\Playground;

use App\Enums\Capability;
use App\Models\AiModel;
use App\Models\Conversation;
use App\Models\Run;
use App\Models\User;
use App\Services\Playground\SafeMarkdownRenderer;
use App\Services\Registry\ModelRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app', ['fullBleed' => true])]
#[Title('Playground')]
class Workspace extends Component
{
    #[Url]
    public ?int $conversationId = null;

    public string $provider = '';

    public string $model = '';

    public string $systemPrompt = '';

    public ?float $temperature = 0.7;

    public ?float $topP = 1.0;

    public int $maxTokens = 2048;

    public string $prompt = '';

    public string $search = '';

    public ?int $editingTitleId = null;

    public string $editingTitleValue = '';

    public ?int $inspectingRunId = null;

    public function mount(ModelRegistry $registry): void
    {
        $providers = $registry->enabledProviders();
        $firstProvider = $providers->first();

        if ($firstProvider !== null) {
            $this->provider = $firstProvider->slug;
            $defaultModel = $registry->defaultModelForProvider($this->provider);

            if ($defaultModel instanceof AiModel) {
                $this->model = $defaultModel->model_id;
                $this->maxTokens = min(2048, $defaultModel->max_output);
            }
        }

        if ($this->conversationId !== null) {
            $this->selectConversation($this->conversationId);
        }

        $prefillPrompt = request()->query('prompt');
        if (is_string($prefillPrompt) && $prefillPrompt !== '') {
            $this->prompt = $prefillPrompt;
        }
    }

    public function updatedProvider(string $value, ModelRegistry $registry): void
    {
        $defaultModel = $registry->defaultModelForProvider($value);

        if ($defaultModel instanceof AiModel) {
            $this->model = $defaultModel->model_id;
            $this->maxTokens = min($this->maxTokens, $defaultModel->max_output);
        } else {
            $this->model = '';
        }
    }

    public function updatedModel(string $value, ModelRegistry $registry): void
    {
        $selected = $registry->findEnabledModel($this->provider, $value);

        if ($selected instanceof AiModel) {
            $this->maxTokens = min($this->maxTokens, $selected->max_output);
        }
    }

    public function newConversation(): void
    {
        $this->conversationId = null;
        $this->prompt = '';
        $this->inspectingRunId = null;
    }

    public function selectConversation(int $id): void
    {
        $conversation = Conversation::query()->find($id);

        if (! $conversation instanceof Conversation || ! Gate::allows('view', $conversation)) {
            $this->conversationId = null;

            return;
        }

        $this->conversationId = $conversation->id;
        $this->systemPrompt = (string) ($conversation->system_prompt ?? '');
        $this->inspectingRunId = null;
    }

    public function togglePin(int $id): void
    {
        $conversation = Conversation::query()->findOrFail($id);
        Gate::authorize('update', $conversation);

        $conversation->update(['pinned' => ! $conversation->pinned]);
    }

    public function startRename(int $id): void
    {
        $conversation = Conversation::query()->findOrFail($id);
        Gate::authorize('update', $conversation);

        $this->editingTitleId = $conversation->id;
        $this->editingTitleValue = $conversation->title;
    }

    public function saveRename(): void
    {
        if ($this->editingTitleId === null) {
            return;
        }

        $conversation = Conversation::query()->findOrFail($this->editingTitleId);
        Gate::authorize('update', $conversation);

        $title = trim($this->editingTitleValue);

        if ($title !== '') {
            $conversation->update(['title' => mb_substr($title, 0, 200)]);
        }

        $this->editingTitleId = null;
        $this->editingTitleValue = '';
    }

    public function deleteConversation(int $id): void
    {
        $conversation = Conversation::query()->findOrFail($id);
        Gate::authorize('delete', $conversation);

        $conversation->delete();

        if ($this->conversationId === $id) {
            $this->conversationId = null;
        }
    }

    public function inspectRun(?int $runId): void
    {
        if ($runId === null) {
            $this->inspectingRunId = null;

            return;
        }

        $run = Run::query()->findOrFail($runId);
        Gate::authorize('view', $run);
        $this->inspectingRunId = $run->id;
    }

    public function prepareEditAndResend(int $runId): void
    {
        $run = Run::query()->findOrFail($runId);
        Gate::authorize('view', $run);

        $this->prompt = $run->prompt;
        $this->provider = $run->provider;
        $this->model = $run->model;
    }

    public function onStreamFinished(?int $conversationId = null): void
    {
        if ($conversationId !== null) {
            $this->conversationId = $conversationId;
        }
    }

    public function render(ModelRegistry $registry, SafeMarkdownRenderer $markdown): View
    {
        /** @var User $user */
        $user = Auth::user();

        $providers = $registry->enabledProviders();
        $providerModels = $registry->enabledModels($this->provider ?: null);
        $selectedModel = ($this->provider !== '' && $this->model !== '')
            ? $registry->findEnabledModel($this->provider, $this->model)
            : $providerModels->first();

        $conversations = Conversation::query()
            ->where('user_id', $user->id)
            ->when(trim($this->search) !== '', fn ($q) => $q->where('title', 'like', '%'.trim($this->search).'%'))
            ->orderByDesc('pinned')
            ->orderByDesc('updated_at')
            ->limit(50)
            ->get();

        $activeConversation = $this->conversationId
            ? Conversation::query()
                ->where('user_id', $user->id)
                ->with(['runs' => fn ($q) => $q->orderBy('id')])
                ->find($this->conversationId)
            : null;

        $inspectingRun = $this->inspectingRunId
            ? Run::query()->where('user_id', $user->id)->find($this->inspectingRunId)
            : null;

        return view('livewire.playground.workspace', [
            'providers' => $providers,
            'providerModels' => $providerModels,
            'selectedModel' => $selectedModel,
            'supportsSystemPrompt' => $selectedModel?->supports(Capability::SystemPrompt) ?? true,
            'supportsTemperature' => $selectedModel?->supports(Capability::Temperature) ?? true,
            'supportsTopP' => $selectedModel?->supports(Capability::TopP) ?? true,
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'inspectingRun' => $inspectingRun,
            'markdown' => $markdown,
        ]);
    }
}
