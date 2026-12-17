<?php

namespace App\Models;

use App\Enums\KeySource;
use App\Enums\Provider;
use App\Enums\RunStatus;
use Database\Factories\RunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $ulid
 * @property ?int $user_id
 * @property ?int $conversation_id
 * @property ?int $comparison_id
 * @property string $provider
 * @property string $model
 * @property string $mode
 * @property ?array<string, mixed> $params
 * @property string $prompt
 * @property ?string $response
 * @property ?array<string, mixed> $structured_output
 * @property ?array<int, array<string, mixed>> $tool_trace
 * @property ?array<string, mixed> $inspector_payload
 * @property RunStatus $status
 * @property ?string $error_code
 * @property ?string $error_message
 * @property ?int $input_tokens
 * @property ?int $output_tokens
 * @property ?string $cost_usd
 * @property ?int $latency_ms
 * @property ?int $first_token_ms
 * @property ?KeySource $key_source
 * @property ?string $ip_hash
 * @property-read ?User $user
 * @property-read ?Conversation $conversation
 * @property-read ?Comparison $comparison
 */
#[Fillable([
    'ulid',
    'user_id',
    'conversation_id',
    'comparison_id',
    'provider',
    'model',
    'mode',
    'params',
    'prompt',
    'response',
    'structured_output',
    'tool_trace',
    'inspector_payload',
    'status',
    'error_code',
    'error_message',
    'input_tokens',
    'output_tokens',
    'cost_usd',
    'latency_ms',
    'first_token_ms',
    'key_source',
    'ip_hash',
])]
class Run extends Model
{
    /** @use HasFactory<RunFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Run $run): void {
            if (blank($run->ulid)) {
                $run->ulid = (string) Str::ulid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'params' => 'array',
            'structured_output' => 'array',
            'tool_trace' => 'array',
            'inspector_payload' => 'array',
            'status' => RunStatus::class,
            'key_source' => KeySource::class,
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'cost_usd' => 'decimal:8',
            'latency_ms' => 'integer',
            'first_token_ms' => 'integer',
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
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * @return BelongsTo<Comparison, $this>
     */
    public function comparison(): BelongsTo
    {
        return $this->belongsTo(Comparison::class);
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function providerEnum(): ?Provider
    {
        return Provider::tryFrom($this->provider);
    }

    public function formattedCost(): string
    {
        if ($this->cost_usd === null) {
            return 'estimate unavailable';
        }

        $value = (float) $this->cost_usd;

        if ($value === 0.0 && $this->input_tokens === null && $this->output_tokens === null) {
            return 'estimate unavailable';
        }

        return '$'.number_format($value, 6);
    }
}
