<?php

namespace App\Livewire\Compare;

use App\Actions\Playground\CreateComparison;
use App\Models\AiModel;
use App\Models\Comparison;
use App\Models\Run;
use App\Models\User;
use App\Services\Registry\ModelRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Compare Models')]
class CompareWorkspace extends Component
{
    public string $prompt = '';

    public string $systemPrompt = '';

    public int $maxTokens = 1024;

    public ?float $temperature = 0.7;

    public bool $blindMode = false;

    /**
     * 2 or 3 model targets: each entry is ['provider' => slug, 'model' => model_id].
     *
     * @var list<array{provider: string, model: string}>
     */
    public array $targets = [];

    public ?int $activeComparisonId = null;

    public function mount(ModelRegistry $registry): void
    {
        $providers = $registry->enabledProviders();

        foreach ($providers->take(3) as $provider) {
            $default = $registry->defaultModelForProvider($provider->slug);

            if ($default instanceof AiModel) {
                $this->targets[] = [
                    'provider' => $provider->slug,
                    'model' => $default->model_id,
                ];
            }
        }
    }

    public function addTarget(ModelRegistry $registry): void
    {
        if (count($this->targets) >= 3) {
            return;
        }

        $first = $registry->enabledModels()->first();

        if ($first instanceof AiModel) {
            $this->targets[] = [
                'provider' => $first->provider->slug,
                'model' => $first->model_id,
            ];
        }
    }

    public function removeTarget(int $index): void
    {
        if (count($this->targets) <= 2) {
            return;
        }

        unset($this->targets[$index]);
        $this->targets = array_values($this->targets);
    }

    public function updateTargetModel(int $index, string $combined): void
    {
        $parts = explode('|', $combined, 2);

        if (count($parts) === 2 && isset($this->targets[$index])) {
            $this->targets[$index] = [
                'provider' => $parts[0],
                'model' => $parts[1],
            ];
        }
    }

    /**
     * Create a persisted Comparison record and return its ID so the browser starts concurrent SSE streams.
     */
    public function startComparison(CreateComparison $action): int
    {
        $this->validate([
            'prompt' => ['required', 'string', 'max:32000'],
            'targets' => ['required', 'array', 'min:2', 'max:3'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        $comparison = $action->handle(
            user: $user,
            prompt: $this->prompt,
            systemPrompt: $this->systemPrompt !== '' ? $this->systemPrompt : null,
            params: [
                'temperature' => $this->temperature,
                'max_tokens' => $this->maxTokens,
            ],
            blindMode: $this->blindMode,
        );

        $this->activeComparisonId = $comparison->id;

        return $comparison->id;
    }

    public function voteWinner(int $runId): void
    {
        if ($this->activeComparisonId === null) {
            return;
        }

        $comparison = Comparison::query()->findOrFail($this->activeComparisonId);
        Gate::authorize('update', $comparison);

        $run = Run::query()
            ->where('comparison_id', $comparison->id)
            ->whereKey($runId)
            ->firstOrFail();

        $comparison->update(['winner_run_id' => $run->id]);
    }

    public function refreshComparison(): void
    {
        // Triggers Livewire re-render with freshly saved run metrics.
    }

    public function render(ModelRegistry $registry): View
    {
        /** @var User $user */
        $user = Auth::user();

        $allModels = $registry->enabledModels();

        $activeComparison = $this->activeComparisonId
            ? Comparison::query()
                ->where('user_id', $user->id)
                ->with(['runs' => fn ($q) => $q->orderBy('id')])
                ->find($this->activeComparisonId)
            : null;

        $fastestRunId = null;
        $cheapestRunId = null;

        if ($activeComparison !== null && $activeComparison->runs->isNotEmpty()) {
            $completed = $activeComparison->runs->filter(fn (Run $r): bool => $r->status->value === 'completed');

            $fastestRunId = $completed
                ->filter(fn (Run $r): bool => $r->latency_ms !== null)
                ->sortBy('latency_ms')
                ->first()?->id;

            $cheapestRunId = $completed
                ->filter(fn (Run $r): bool => $r->cost_usd !== null)
                ->sortBy(fn (Run $r): float => (float) $r->cost_usd)
                ->first()?->id;
        }

        return view('livewire.compare.compare-workspace', [
            'allModels' => $allModels,
            'activeComparison' => $activeComparison,
            'fastestRunId' => $fastestRunId,
            'cheapestRunId' => $cheapestRunId,
        ]);
    }
}
