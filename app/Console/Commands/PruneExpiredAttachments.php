<?php

namespace App\Console\Commands;

use App\Models\Attachment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneExpiredAttachments extends Command
{
    protected $signature = 'attachments:prune';

    protected $description = 'Delete expired private vision/document attachments from disk and database (24h retention).';

    public function handle(): int
    {
        $expired = Attachment::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        $deletedCount = 0;

        foreach ($expired as $attachment) {
            if (Storage::disk($attachment->disk)->exists($attachment->path)) {
                Storage::disk($attachment->disk)->delete($attachment->path);
            }

            $attachment->delete();
            $deletedCount++;
        }

        $this->info("Pruned {$deletedCount} expired attachment(s).");

        return self::SUCCESS;
    }
}
