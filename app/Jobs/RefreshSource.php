<?php

namespace App\Jobs;

use App\Models\Source;
use App\Sources\ListingRecorder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Sleep;
use Throwable;

/**
 * Fetches a Source's listings and stores them. One job fetches pages until it reaches PAGES_PER_JOB or
 * SECONDS_PER_JOB, waiting between requests to stay inside the Source's rate limit, then queues the next job from
 * where it stopped. That keeps each job inside its 80-second timeout and the database queue's 90-second
 * retry_after, so a slow refresh is never picked up twice.
 *
 * Every job of one Refresh carries the id that Source::claimRefresh() returned. A job stops as soon as the Source
 * is switched off or another Refresh has taken over, so a stale job can never run alongside its replacement.
 */
class RefreshSource implements ShouldQueue
{
    use Queueable;

    public const int PAGES_PER_JOB = 20;

    /**
     * After this long a job starts no new page. The worst page after it, with the HTTP timeout and retries, still
     * ends inside the job timeout.
     */
    public const int SECONDS_PER_JOB = 30;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public int $timeout = 80;

    public function __construct(
        public Source $source,
        public string $refreshId,
        public ?string $cursor = null,
    ) {}

    public function handle(ListingRecorder $recorder): void
    {
        $adapter = $this->source->adapter();
        $cursor = $this->cursor;
        $deadline = now()->addSeconds(self::SECONDS_PER_JOB);

        for ($page = 1; $page <= self::PAGES_PER_JOB; $page++) {
            if ($page > 1) {
                Sleep::for($adapter->millisecondsBetweenRequests())->milliseconds();
            }

            if (! $this->ownsRunningRefresh()) {
                return;
            }

            $listingPage = $adapter->fetchPage($cursor);
            $recorder->record($this->source, $listingPage->listings);
            $cursor = $listingPage->nextCursor;

            if ($cursor === null) {
                $this->source->endRefresh($this->refreshId, completed: true);

                return;
            }

            if (now()->greaterThanOrEqualTo($deadline)) {
                break;
            }
        }

        // The sync queue ignores the delay, so wait here too.
        Sleep::for($adapter->millisecondsBetweenRequests())->milliseconds();

        if ($this->ownsRunningRefresh()) {
            self::dispatch($this->source, $this->refreshId, $cursor);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->source->endRefresh($this->refreshId, completed: false);
    }

    /**
     * Whether this job's Refresh is still the Source's running one and the Source is still switched on. A Refresh
     * of a switched-off Source ends here.
     *
     * @phpstan-impure
     */
    private function ownsRunningRefresh(): bool
    {
        $this->source->refresh();

        if ($this->source->refresh_id !== $this->refreshId) {
            return false;
        }

        if (! $this->source->is_enabled) {
            $this->source->endRefresh($this->refreshId, completed: false);

            return false;
        }

        return true;
    }
}
