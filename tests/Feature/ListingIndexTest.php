<?php

use App\Enums\Condition;
use App\Enums\Technology;
use App\Models\Listing;
use App\Models\Source;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('sends guests to the login page', function () {
    $this->get(route('listings.index'))->assertRedirect(route('login'));
});

it('lists the cheapest per terabyte first', function () {
    $middle = Listing::factory()->priced(10000, 4000)->create();
    $cheapest = Listing::factory()->priced(16000, 8000)->create();
    $dearest = Listing::factory()->priced(6000, 1000)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('listings.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('listings/index')
            ->where('listings.data.0.id', $cheapest->id)
            ->where('listings.data.0.price_per_tb', 2000)
            ->where('listings.data.0.url', $cheapest->url)
            ->where('listings.data.1.id', $middle->id)
            ->where('listings.data.2.id', $dearest->id));
});

it('filters by technology, condition, source and capacity', function (array $query, string $expected) {
    $source = Source::factory()->create(['slug' => 'scan']);
    $listings = [
        'hdd' => Listing::factory()->create(['technology' => Technology::Hdd, 'condition' => Condition::New, 'capacity_gb' => 8000]),
        'ssd' => Listing::factory()->create(['technology' => Technology::Ssd, 'condition' => Condition::New, 'capacity_gb' => 1000]),
        'used' => Listing::factory()->create(['technology' => Technology::Hdd, 'condition' => Condition::Used, 'capacity_gb' => 4000]),
        'scan' => Listing::factory()->for($source)->create(['technology' => Technology::Ssd, 'condition' => Condition::Refurbished, 'capacity_gb' => 2000]),
    ];

    $this->actingAs(User::factory()->create())
        ->get(route('listings.index', $query))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('listings.data', 1)
            ->where('listings.data.0.id', $listings[$expected]->id));
})->with([
    'technology' => [['technology' => 'ssd', 'condition' => 'new'], 'ssd'],
    'condition' => [['condition' => 'used'], 'used'],
    'source' => [['source' => 'scan'], 'scan'],
    'capacity range' => [['min_tb' => '5', 'max_tb' => '10'], 'hdd'],
    'capacity range, inclusive' => [['min_tb' => '1.5', 'max_tb' => '2', 'technology' => 'ssd'], 'scan'],
    'maximum capacity only' => [['max_tb' => '1'], 'ssd'],
]);

it('treats a zero capacity bound as a bound', function () {
    Listing::factory()->create(['capacity_gb' => 1000]);

    $this->actingAs(User::factory()->create())
        ->get(route('listings.index', ['min_tb' => '0', 'max_tb' => '0']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('listings.data', 0));
});

it('rejects a maximum capacity below the minimum', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('listings.index', ['min_tb' => '5', 'max_tb' => '2']))
        ->assertInvalid(['max_tb']);
});

it('hides listings from a source that is switched off', function () {
    Listing::factory()->for(Source::factory()->disabled())->create();
    $shown = Listing::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('listings.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('listings.data', 1)
            ->where('listings.data.0.id', $shown->id)
            ->where('sources', fn ($sources): bool => collect($sources)->pluck('value')->doesntContain(fn (string $slug): bool => $slug !== 'pricepergig' && $slug !== $shown->source->slug)));
});

it('rejects filters it does not know', function (array $query) {
    $this->actingAs(User::factory()->create())
        ->get(route('listings.index', $query))
        ->assertInvalid(array_keys($query));
})->with([
    'technology' => [['technology' => 'tape']],
    'condition' => [['condition' => 'broken']],
    'source' => [['source' => 'nowhere']],
    'capacity' => [['min_tb' => '-1']],
]);
