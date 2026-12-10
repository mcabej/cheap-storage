<?php

namespace App\Sources;

/**
 * Fetches one Source's listings a page at a time. A refresh starts with a null cursor and follows each page's
 * next cursor until it is null.
 */
interface SourceAdapter
{
    public function fetchPage(?string $cursor): ListingPage;

    /**
     * The least time between two requests to the Source, which keeps a refresh inside its rate limit.
     */
    public function millisecondsBetweenRequests(): int;
}
