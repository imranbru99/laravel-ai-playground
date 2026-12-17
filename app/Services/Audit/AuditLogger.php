<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Usage\BudgetAndLimitGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public function __construct(
        private readonly BudgetAndLimitGuard $guard,
    ) {}

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        string $action,
        ?Model $subject = null,
        array $metadata = [],
        ?User $admin = null,
    ): AuditLog {
        $actor = $admin ?? (Auth::user() instanceof User ? Auth::user() : null);

        return AuditLog::create([
            'admin_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject !== null ? $subject::class : null,
            'subject_id' => $subject !== null ? (int) $subject->getKey() : null,
            'metadata' => $metadata !== [] ? $metadata : null,
            'ip_hash' => $this->guard->hashIp(request()->ip()),
            'created_at' => now(),
        ]);
    }
}
