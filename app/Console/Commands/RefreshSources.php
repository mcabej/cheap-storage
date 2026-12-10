<?php

namespace App\Console\Commands;

use App\Jobs\RefreshSource;
use App\Models\Source;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('source:refresh {source? : The slug of one Source; every enabled Source when left out}')]
#[Description('Queue a refresh for each enabled Source that is not already refreshing')]
class RefreshSources extends Command
{
    public function handle(): int
    {
        $slug = $this->argument('source');

        $sources = Source::query()
            ->enabled()
            ->when(is_string($slug), fn ($query) => $query->where('slug', $slug))
            ->get();

        if (is_string($slug) && $sources->isEmpty()) {
            $this->components->error("No enabled Source has the slug [{$slug}].");

            return self::FAILURE;
        }

        foreach ($sources as $source) {
            if ($source->isRefreshing()) {
                $this->components->warn("{$source->name} is already refreshing.");

                continue;
            }

            $source->update(['refresh_started_at' => now()]);
            RefreshSource::dispatch($source);
            $this->components->info("Queued a refresh of {$source->name}.");
        }

        return self::SUCCESS;
    }
}
