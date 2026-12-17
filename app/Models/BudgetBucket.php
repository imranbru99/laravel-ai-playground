<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $period_key
 * @property string $reserved_usd
 * @property string $spent_usd
 * @property ?Carbon $cap_alerted_at
 */
#[Fillable(['period_key', 'reserved_usd', 'spent_usd', 'cap_alerted_at'])]
class BudgetBucket extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reserved_usd' => 'decimal:8',
            'spent_usd' => 'decimal:8',
            'cap_alerted_at' => 'datetime',
        ];
    }
}
