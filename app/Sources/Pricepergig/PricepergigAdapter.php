<?php

namespace App\Sources\Pricepergig;

use App\Enums\Condition;
use App\Enums\Technology;
use App\Sources\ListingData;
use App\Sources\ListingPage;
use App\Sources\SourceAdapter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reads UK HDD and SSD listings from pricepergig's PostgREST API. docs/sources.md sets the limits: at most 30
 * requests a minute and 50 rows a request, and the url field is stored unchanged because it carries their
 * affiliate tag. Pages follow the row id, so rows that appear or disappear during a refresh don't shift later pages.
 */
class PricepergigAdapter implements SourceAdapter
{
    public const int ROWS_PER_REQUEST = 50;

    /**
     * pricepergig marketplaces and the Market each one belongs to.
     */
    private const array MARKETPLACE_MARKETS = [
        'amazon.co.uk' => 'uk',
        'ebay.co.uk' => 'uk',
    ];

    private const array TECHNOLOGIES = [
        'HDD' => Technology::Hdd,
        'SSD' => Technology::Ssd,
    ];

    private const array CONDITIONS = [
        'New' => Condition::New,
        'Used' => Condition::Used,
        'Refurbished' => Condition::Refurbished,
        // eBay's "Open Box" items have been opened, so they are not new.
        'Open Box' => Condition::Used,
    ];

    /**
     * The currency values a Market's rows carry. Amazon UK rows say "£" and eBay UK rows say "GBP".
     */
    private const array MARKET_CURRENCIES = [
        'uk' => ['£', 'GBP'],
    ];

    public function fetchPage(?string $cursor): ListingPage
    {
        $query = [
            'marketplace' => 'in.('.implode(',', array_keys(self::MARKETPLACE_MARKETS)).')',
            'technology' => 'in.('.implode(',', array_keys(self::TECHNOLOGIES)).')',
            'order' => 'id.asc',
            'limit' => self::ROWS_PER_REQUEST,
        ];

        if ($cursor !== null) {
            $query['id'] = "gt.{$cursor}";
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = Http::baseUrl((string) config('services.pricepergig.url'))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(10)
            ->retry([2000, 5000], 0, fn (Throwable $exception): bool => $exception instanceof ConnectionException
                || ($exception instanceof RequestException
                    && ($exception->response->serverError() || $exception->response->status() === 429)))
            ->get('/drives', $query)
            ->throw()
            ->json();

        $listings = [];

        foreach ($rows as $row) {
            $listing = $this->toListingData($row);

            if ($listing !== null) {
                $listings[] = $listing;
            }
        }

        $lastRow = end($rows);
        $nextCursor = count($rows) === self::ROWS_PER_REQUEST && is_array($lastRow) ? (string) $lastRow['id'] : null;

        return new ListingPage($listings, $nextCursor);
    }

    public function millisecondsBetweenRequests(): int
    {
        return (int) config('services.pricepergig.milliseconds_between_requests');
    }

    /**
     * Map one API row, or return null when the row lacks something a Listing needs. The cleaning pipeline will
     * take over the doubtful rows later.
     *
     * @param  array<string, mixed>  $row
     */
    private function toListingData(array $row): ?ListingData
    {
        $marketCode = self::MARKETPLACE_MARKETS[$row['marketplace'] ?? ''] ?? null;
        $technology = self::TECHNOLOGIES[$row['technology'] ?? ''] ?? null;
        $condition = self::CONDITIONS[$row['condition'] ?? ''] ?? null;
        $capacityGb = is_numeric($row['capacity_gb'] ?? null) ? (int) round((float) $row['capacity_gb']) : 0;
        $price = is_numeric($row['price'] ?? null) ? (int) round((float) $row['price'] * 100) : 0;
        $url = $row['url'] ?? null;
        $title = $row['name'] ?? null;

        if ($marketCode === null || $technology === null || $condition === null
            || $capacityGb <= 0 || $price <= 0
            || ! in_array($row['currency'] ?? null, self::MARKET_CURRENCIES[$marketCode], true)
            || ! $this->isWebUrl($url) || ! is_string($title) || $title === '' || ! isset($row['id'])) {
            return null;
        }

        $brand = $row['brand'] ?? null;

        return new ListingData(
            externalId: (string) $row['id'],
            marketCode: $marketCode,
            shop: (string) $row['marketplace'],
            title: $title,
            brand: is_string($brand) && $brand !== '' ? $brand : null,
            technology: $technology,
            condition: $condition,
            capacityGb: $capacityGb,
            price: $price,
            url: $url,
            raw: $row,
        );
    }

    /**
     * Whether a url is an absolute http or https link, so an outbound link can only ever lead to a Shop. The url
     * itself is kept unchanged.
     *
     * @phpstan-assert-if-true string $url
     */
    private function isWebUrl(mixed $url): bool
    {
        if (! is_string($url)) {
            return false;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);

        return in_array(is_string($scheme) ? strtolower($scheme) : null, ['http', 'https'], true)
            && is_string($host) && $host !== '';
    }
}
