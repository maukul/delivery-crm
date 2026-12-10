<?php

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fixtures\Models\Country;

/**
 * The queries one request to the fixture list runs.
 *
 * @return list<string>
 */
function listQueries(string $url): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();

    test()->get($url)->assertOk();

    DB::disableQueryLog();

    return array_column(DB::getQueryLog(), 'query');
}

it('runs the same queries for a page of 5 and of 25 records', function (string $url) {
    Country::factory()->withArea()->count(5)->create();

    $fewRecords = listQueries($url);

    Country::factory()->withArea()->count(20)->create();

    expect(listQueries($url))->toBe($fewRecords);
})->with([
    'the whole list' => '/admin/countries',
    'search, filters and sorting' => '/admin/countries?search=xyz&filter[has_area]=1&sort=name&direction=desc',
]);

it('passes the page of records with their actions', function () {
    $country = Country::factory()->withArea(603628.5)->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);

    $this->get('/admin/countries')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Countries/Index')
            ->where('abilities', ['create' => true, 'update' => true, 'delete' => true, 'trash' => true])
            ->where('items.data.0', [
                'id' => $country->id,
                'name' => 'Україна',
                'code' => 'UA',
                'area' => 603628.5,
                'editUrl' => route('admin.countries.edit', $country),
                'destroyUrl' => route('admin.countries.destroy', $country->id),
            ]));
});
