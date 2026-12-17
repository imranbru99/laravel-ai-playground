<?php

namespace App\Models;

use App\Services\Templates\PromptTemplateRenderer;
use Database\Factories\PromptTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property ?int $user_id
 * @property string $category
 * @property string $title
 * @property string $body
 * @property ?list<string> $variables
 * @property bool $is_public
 * @property-read ?User $user
 */
#[Fillable(['user_id', 'category', 'title', 'body', 'variables', 'is_public'])]
class PromptTemplate extends Model
{
    /** @use HasFactory<PromptTemplateFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (PromptTemplate $template): void {
            $template->variables = PromptTemplateRenderer::extractVariables($template->body);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'is_public' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isSystem(): bool
    {
        return $this->user_id === null;
    }
}
