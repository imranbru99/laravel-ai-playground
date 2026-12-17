<?php

namespace App\Models;

use App\Enums\Capability;
use Database\Factories\AiModelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $provider_id
 * @property string $model_id
 * @property string $label
 * @property array<string, bool> $capabilities
 * @property int $context_window
 * @property int $max_output
 * @property string $input_price_per_mtok
 * @property string $output_price_per_mtok
 * @property bool $enabled
 * @property bool $is_default
 * @property bool $is_demo_allowed
 * @property ?Carbon $checked_at
 * @property-read AiProvider $provider
 */
#[Fillable([
    'provider_id',
    'model_id',
    'label',
    'capabilities',
    'context_window',
    'max_output',
    'input_price_per_mtok',
    'output_price_per_mtok',
    'enabled',
    'is_default',
    'is_demo_allowed',
    'checked_at',
])]
class AiModel extends Model
{
    /** @use HasFactory<AiModelFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(function (AiModel $model): void {
            if ($model->is_default) {
                static::query()
                    ->where('provider_id', $model->provider_id)
                    ->whereKeyNot($model->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capabilities' => 'array',
            'context_window' => 'integer',
            'max_output' => 'integer',
            'input_price_per_mtok' => 'decimal:4',
            'output_price_per_mtok' => 'decimal:4',
            'enabled' => 'boolean',
            'is_default' => 'boolean',
            'is_demo_allowed' => 'boolean',
            'checked_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<AiProvider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }

    /**
     * @param  Builder<AiModel>  $query
     * @return Builder<AiModel>
     */
    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('enabled', true);
    }

    public function supports(Capability|string $capability): bool
    {
        $key = $capability instanceof Capability ? $capability->value : $capability;
        $flags = $this->capabilities ?? [];

        return (bool) ($flags[$key] ?? false);
    }

    /**
     * @return list<string>
     */
    public function enabledCapabilities(): array
    {
        $flags = $this->capabilities ?? [];
        $enabled = [];

        foreach (Capability::cases() as $capability) {
            if (! empty($flags[$capability->value])) {
                $enabled[] = $capability->value;
            }
        }

        return $enabled;
    }
}
