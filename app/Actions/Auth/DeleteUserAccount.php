<?php

namespace App\Actions\Auth;

use App\Models\Attachment;
use App\Models\Run;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DeleteUserAccount
{
    public function handle(User $user, Request $request): void
    {
        $runIds = Run::query()->where('user_id', $user->id)->pluck('id');

        if ($runIds->isNotEmpty()) {
            $attachments = Attachment::query()->whereIn('run_id', $runIds)->get();

            foreach ($attachments as $attachment) {
                if (Storage::disk($attachment->disk)->exists($attachment->path)) {
                    Storage::disk($attachment->disk)->delete($attachment->path);
                }
            }
        }

        Run::query()->where('user_id', $user->id)->delete();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
