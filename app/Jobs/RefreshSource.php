<?php

namespace App\Jobs;

use App\Models\Source;
use App\Sources\ListingRecorder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Sleep;
use Throwable;

/**
 * Fetches a Source's listings and stores them. One job fetches up to PAGES_PER_JOB pages, waiting between
 * requests to stay inside the Source's rate limit, then queues the next job from where it stopped. That keeps each
 * job well inside the database queue's 90-second retry_after, so a slow refresh is never picked up twice.
 */
class RefreshSource implements ShouldQueue
{
    use Queueable;

    public const int PAGES_PER_JOB = 20;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public int $timeout = 80;

    public function __construct(
        public Source $source,
        public ?string $cursor = null,
    ) {}

    public function handle(ListingRecorder $recorder): void
    {
        $source = $this->source;

        if (! $source->is_enabled) {
            $source->update(['refresh_started_at' => null]);

            return;
        }

        if ($this->cursor === null) {
            $source->update(['refresh_started_at' => now()]);
        }

        $adapter = $source->adapter();
        $cursor = $this->cursor;

        for ($page = 1; $page <= self::PAGES_PER_JOB; $page++) {
            if ($page > 1) {
                Sleep::for($adapter->millisecondsBetweenRequests())->milliseconds();
            }

            $listingPage = $adapter->fetchPage($cursor);
            $recorder->record($source, $listingPage->listings);
            $cursor = $listingPage->nextCursor;

            if ($cursor === null) {
                $source->update(['refresh_started_at' => null, 'last_refreshed_at' => now()]);

                return;
            }
        }

        // The sync queue ignores the delay, so wait here too.
        Sleep::for($adapter->millisecondsBetweenRequests())->milliseconds();

        self::dispatch($source, $cursor);
    }

    public function failed(?Throwable $exception): void
    {
        $this->source->update(['refresh_started_at' => null]);
    }
}
