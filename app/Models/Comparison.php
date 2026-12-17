<?php

namespace App\Models;

use Database\Factories\ComparisonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $prompt
 * @property ?string $system_prompt
 * @property ?array<string, mixed> $params
 * @property bool $blind_mode
 * @property ?int $winner_run_id
 * @property-read User $user
 * @property-read ?Run $winnerRun
 */
#[Fillable(['user_id', 'prompt', 'system_prompt', 'params', 'blind_mode', 'winner_run_id'])]
class Comparison extends Model
{
    /** @use HasFactory<ComparisonFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'params' => 'array',
            'blind_mode' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Run, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(Run::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<Run, $this>
     */
    public function winnerRun(): BelongsTo
    {
        return $this->belongsTo(Run::class, 'winner_run_id');
    }
}
