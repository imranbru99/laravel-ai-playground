<?php

namespace App\Console\Commands;

use App\Models\Attachment;
use App\Models\Run;
use App\Models\ShareLink;
use App\Services\Settings\SettingsStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneOldRuns extends Command
{
    protected $signature = 'data:prune-retention';

    protected $description = 'Purge runs, attachments, and expired share links older than the configured data_retention_days.';

    public function handle(SettingsStore $settings): int
    {
        $days = max(7, $settings->getInt('data_retention_days', 90));
        $cutoff = now()->subDays($days);

        $oldRunIds = Run::query()
            ->where('created_at', '<', $cutoff)
            ->pluck('id');

        if ($oldRunIds->isNotEmpty()) {
            $attachments = Attachment::query()->whereIn('run_id', $oldRunIds)->get();

            foreach ($attachments as $attachment) {
                if (Storage::disk($attachment->disk)->exists($attachment->path)) {
                    Storage::disk($attachment->disk)->delete($attachment->path);
                }
            }

            $deletedRuns = Run::query()->whereIn('id', $oldRunIds)->delete();
        } else {
            $deletedRuns = 0;
        }

        $deletedLinks = ShareLink::query()
            ->where(function ($q) use ($cutoff): void {
                $q->whereNotNull('revoked_at')->where('revoked_at', '<', $cutoff);
            })
            ->orWhere(function ($q) use ($cutoff): void {
                $q->whereNotNull('expires_at')->where('expires_at', '<', $cutoff);
            })
            ->delete();

        $this->info("Pruned {$deletedRuns} run(s) and {$deletedLinks} share link(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
