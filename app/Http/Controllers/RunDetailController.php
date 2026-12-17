<?php

namespace App\Http\Controllers;

use App\Actions\Sharing\CreateShareLink;
use App\Models\Run;
use App\Models\ShareLink;
use App\Models\User;
use App\Services\Playground\SafeMarkdownRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RunDetailController extends Controller
{
    public function __construct(
        private readonly SafeMarkdownRenderer $markdown,
    ) {}

    public function show(Run $run): View
    {
        Gate::authorize('view', $run);

        $shareLinks = ShareLink::query()
            ->where('run_id', $run->id)
            ->latest()
            ->get();

        return view('runs.show', [
            'run' => $run,
            'shareLinks' => $shareLinks,
            'markdown' => $this->markdown,
        ]);
    }

    public function createShare(Request $request, Run $run, CreateShareLink $action): RedirectResponse
    {
        Gate::authorize('view', $run);

        $validated = $request->validate([
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'confirmed_warning' => ['accepted'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $action->handle(
            user: $user,
            run: $run,
            expiresInDays: isset($validated['expires_in_days']) ? (int) $validated['expires_in_days'] : 7,
        );

        return redirect()->route('history.show', $run)->with('status', 'Read-only share link created (noindex, attachments excluded).');
    }

    public function revokeShare(ShareLink $shareLink): RedirectResponse
    {
        Gate::authorize('update', $shareLink);

        $shareLink->forceFill(['revoked_at' => now()])->save();

        return back()->with('status', 'Share link revoked.');
    }
}
