<?php

namespace App\Console\Commands;

use App\Models\Source;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('listings:prune')]
#[Description('Delete listings not seen within their Source\'s retention period')]
class PruneListings extends Command
{
    public function handle(): int
    {
        $sources = Source::query()->whereNotNull('retention_hours')->get();

        foreach ($sources as $source) {
            $deleted = $source->listings()
                ->where('last_seen_at', '<=', now()->subHours((int) $source->retention_hours))
                ->delete();

            $this->components->info("Deleted {$deleted} listings from {$source->name}.");
        }

        return self::SUCCESS;
    }
}
