<?php

use App\Models\Geo\Country;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\StreetType;

/**
 * Labels of the suggestions the lookup returns.
 *
 * @param  array<string, mixed>  $query
 * @return list<string>
 */
function lookupLabels(string $kind, array $query = []): array
{
    return test()->getJson(route('admin.geo.lookup.search', ['kind' => $kind, ...$query]))
        ->assertOk()
        ->json('items.*.label');
}

beforeEach(fn () => app()->setLocale('uk'));

it('puts names that start with the term first, then the rest by name', function () {
    $region = Region::factory()->create(['name' => ['uk' => 'Київська']]);

    foreach (['Кобровка', 'Бровки', 'Бровари'] as $name) {
        Settlement::factory()->inRegion($region)->create(['name' => ['uk' => $name]]);
    }

    expect(lookupLabels('settlements', ['q' => 'бров', 'region' => $region->id]))
        ->toBe(['Бровари (Київська)', 'Бровки (Київська)', 'Кобровка (Київська)']);
});

it('suggests nothing for a term shorter than two characters', function (string $term) {
    Settlement::factory()->create(['name' => ['uk' => 'Бровари']]);

    $this->getJson(route('admin.geo.lookup.search', ['kind' => 'settlements', 'q' => $term]))
        ->assertOk()
        ->assertExactJson(['items' => [], 'hasMore' => false]);
})->with(['б', ' б ', '']);

it('offers the first twenty countries and street types without a term', function () {
    Country::factory()->count(25)->create();
    StreetType::factory()->count(3)->create();

    $first = Country::query()->orderByTranslation('name')->limit(20)->get()->map->label()->all();

    $this->getJson(route('admin.geo.lookup.search', ['kind' => 'countries']))
        ->assertOk()
        ->assertJsonPath('items.*.label', $first)
        ->assertJsonPath('hasMore', true);

    expect(lookupLabels('street-types'))->toHaveCount(3);
});

it('treats apostrophes alike and percent signs as plain characters', function () {
    Settlement::factory()->create(['name' => ['uk' => "Прип'ять"]]);
    Settlement::factory()->create(['name' => ['uk' => '100%-не']]);
    Settlement::factory()->create(['name' => ['uk' => '100-не']]);

    expect(lookupLabels('settlements', ['q' => 'прип’ять']))->toHaveCount(1)
        ->and(lookupLabels('settlements', ['q' => 'прип\'ять'])[0])->toStartWith('Прип’ять')
        ->and(lookupLabels('settlements', ['q' => '0%']))->toHaveCount(1)
        ->and(lookupLabels('settlements', ['q' => '0%'])[0])->toStartWith('100%-не');
});

it('returns pages of twenty without repeats', function () {
    $country = Country::factory()->create();
    Settlement::factory()->count(45)->for($country)->sequence(fn ($sequence) => ['name' => ['uk' => sprintf('Сілка %02d', $sequence->index)]])->create();

    $pages = collect([1, 2, 3])->map(fn (int $page) => $this->getJson(route('admin.geo.lookup.search', ['kind' => 'settlements', 'q' => 'ка', 'page' => $page]))->assertOk());

    expect($pages->map(fn ($page) => count($page->json('items')))->all())->toBe([20, 20, 5])
        ->and($pages->map(fn ($page) => $page->json('hasMore'))->all())->toBe([true, true, false])
        ->and($pages->flatMap(fn ($page) => $page->json('items.*.id'))->unique())->toHaveCount(45);
});

it('searches names in the interface language only', function () {
    Settlement::factory()->create(['name' => ['uk' => 'Київ', 'en' => 'Kyiv']]);

    expect(lookupLabels('settlements', ['q' => 'kyiv']))->toBe([]);

    $this->withSession(['locale' => 'en']);

    expect(lookupLabels('settlements', ['q' => 'kyiv']))->toHaveCount(1);
});

it('answers only for the six reference books', function () {
    $this->getJson('/admin/geo/lookup/planets?q=ма')->assertNotFound();
});
