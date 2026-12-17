<?php

namespace App\Models;

use Database\Factories\UserApiKeyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $provider_id
 * @property string $key
 * @property string $last_four
 * @property ?Carbon $verified_at
 * @property ?Carbon $last_used_at
 * @property-read User $user
 * @property-read AiProvider $provider
 */
#[Fillable(['user_id', 'provider_id', 'key', 'last_four', 'verified_at', 'last_used_at'])]
#[Hidden(['key'])]
class UserApiKey extends Model
{
    /** @use HasFactory<UserApiKeyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => 'encrypted',
            'verified_at' => 'datetime',
            'last_used_at' => 'datetime',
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
     * @return BelongsTo<AiProvider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }

    public function maskedKey(): string
    {
        return '••••••••'.$this->last_four;
    }
}
