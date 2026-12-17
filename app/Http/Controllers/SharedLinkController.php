<?php

namespace App\Http\Controllers;

use App\Models\ShareLink;
use App\Services\Playground\SafeMarkdownRenderer;
use Illuminate\Http\Response;

class SharedLinkController extends Controller
{
    public function __construct(
        private readonly SafeMarkdownRenderer $markdown,
    ) {}

    public function __invoke(string $token): Response
    {
        $link = ShareLink::query()
            ->where('token', $token)
            ->with(['run', 'comparison.runs'])
            ->first();

        if (! $link instanceof ShareLink || ! $link->isAccessible()) {
            abort(404, 'This shared link has expired or been revoked.');
        }

        $link->increment('views');

        return response()
            ->view('public.shared', [
                'link' => $link,
                'markdown' => $this->markdown,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
