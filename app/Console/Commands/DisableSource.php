<?php

namespace App\Console\Commands;

use App\Models\Source;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('source:disable {source : The slug of the Source}')]
#[Description('Turn a Source off, so it is no longer refreshed and its listings are hidden')]
class DisableSource extends Command
{
    public function handle(): int
    {
        /** @var string $slug */
        $slug = $this->argument('source');
        $source = Source::query()->where('slug', $slug)->first();

        if ($source === null) {
            $this->components->error("No Source has the slug [{$slug}].");

            return self::FAILURE;
        }

        $source->update(['is_enabled' => false]);
        $this->components->info("{$source->name} is off. Its listings are hidden, and retention still removes them.");

        return self::SUCCESS;
    }
}
