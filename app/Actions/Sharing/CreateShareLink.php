<?php

namespace App\Actions\Sharing;

use App\Models\Comparison;
use App\Models\Run;
use App\Models\ShareLink;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CreateShareLink
{
    public function handle(
        User $user,
        ?Run $run = null,
        ?Comparison $comparison = null,
        ?int $expiresInDays = 7,
    ): ShareLink {
        if ($run === null && $comparison === null) {
            throw new InvalidArgumentException('A share link requires either a run or a comparison.');
        }

        return ShareLink::create([
            'user_id' => $user->id,
            'run_id' => $run?->id,
            'comparison_id' => $comparison?->id,
            'token' => Str::random(48),
            'expires_at' => $expiresInDays !== null && $expiresInDays > 0 ? now()->addDays($expiresInDays) : null,
        ]);
    }
}
