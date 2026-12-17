<?php

namespace App\Services\Registry;

use App\Enums\Capability;
use App\Models\AiModel;
use App\Models\AiProvider;
use Illuminate\Database\Eloquent\Collection;

class ModelRegistry
{
    /**
     * @return Collection<int, AiProvider>
     */
    public function enabledProviders(): Collection
    {
        return AiProvider::query()
            ->enabled()
            ->with(['models' => fn ($query) => $query->where('enabled', true)->orderByDesc('is_default')->orderBy('label')])
            ->get();
    }

    /**
     * @return Collection<int, AiModel>
     */
    public function enabledModels(?string $providerSlug = null, ?Capability $requiredCapability = null): Collection
    {
        $query = AiModel::query()
            ->with('provider')
            ->where('enabled', true)
            ->whereHas('provider', function ($q) use ($providerSlug): void {
                $q->where('enabled', true);

                if ($providerSlug !== null) {
                    $q->where('slug', $providerSlug);
                }
            })
            ->orderByDesc('is_default')
            ->orderBy('label');

        $models = $query->get();

        if ($requiredCapability !== null) {
            return $models->filter(fn (AiModel $model): bool => $model->supports($requiredCapability))->values();
        }

        return $models;
    }

    /**
     * @return Collection<int, AiModel>
     */
    public function demoModels(): Collection
    {
        return AiModel::query()
            ->with('provider')
            ->where('enabled', true)
            ->where('is_demo_allowed', true)
            ->whereHas('provider', fn ($q) => $q->where('enabled', true))
            ->orderBy('input_price_per_mtok')
            ->get();
    }

    public function findEnabledModel(string $providerSlug, string $modelId): ?AiModel
    {
        return AiModel::query()
            ->with('provider')
            ->where('model_id', $modelId)
            ->where('enabled', true)
            ->whereHas('provider', fn ($q) => $q->where('slug', $providerSlug)->where('enabled', true))
            ->first();
    }

    public function defaultModelForProvider(string $providerSlug): ?AiModel
    {
        return AiModel::query()
            ->with('provider')
            ->where('enabled', true)
            ->whereHas('provider', fn ($q) => $q->where('slug', $providerSlug)->where('enabled', true))
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }
}
