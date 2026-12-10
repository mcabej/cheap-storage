<?php

namespace App\Console\Commands;

use App\Models\Source;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('source:enable {source : The slug of the Source}')]
#[Description('Turn a Source on, so it is refreshed and its listings are shown')]
class EnableSource extends Command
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

        $source->update(['is_enabled' => true]);
        $this->components->info("{$source->name} is on.");

        return self::SUCCESS;
    }
}
