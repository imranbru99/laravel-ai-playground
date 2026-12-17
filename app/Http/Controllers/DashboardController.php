<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Usage\UserUsageStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly UserUsageStats $usageStats,
    ) {}

    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('dashboard', [
            'user' => $user,
            'stats' => $this->usageStats->forUser($user),
        ]);
    }
}
