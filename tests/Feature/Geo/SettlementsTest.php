<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\Admin\FakePermissions;

beforeEach(function () {
    app()->setLocale('uk');

    $this->ukraine = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна', 'en' => 'Ukraine']]);
    $this->poland = Country::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Польща', 'en' => 'Poland']]);
    $this->kyivRegion = Region::factory()->for($this->ukraine)->create(['name' => ['uk' => 'Київська', 'en' => 'Kyiv']]);
    $this->lvivRegion = Region::factory()->for($this->ukraine)->create(['name' => ['uk' => 'Львівська', 'en' => 'Lviv']]);
    $this->brovarskyi = District::factory()->for($this->kyivRegion)->create(['name' => ['uk' => 'Броварський', 'en' => 'Brovary']]);
    $this->boryspilskyi = District::factory()->for($this->kyivRegion)->create(['name' => ['uk' => 'Бориспільський', 'en' => 'Boryspil']]);
});

/**
 * The form of a settlement with the given fields over a minimal valid one.
 *
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function settlementForm(array $fields = []): array
{
    return [
        'name' => ['uk' => 'Гора'],
        'country_id' => test()->ukraine->id,
        'region_id' => null,
        'district_id' => null,
        'aliases' => [],
        'postal_codes' => [],
        ...$fields,
    ];
}

/**
 * Names on the list of settlements that the query string opens.
 *
 * @return list<string>
 */
function listedSettlements(string $query = ''): array
{
    $response = test()->get('/admin/geo/settlements?'.$query)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Geo/Settlements/Index'));

    return array_column($response->inertiaProps('items.data'), 'name');
}

it('needs a country and creates a settlement with a Ukrainian name and a country', function () {
    $this->post('/admin/geo/settlements', settlementForm(['country_id' => null]))
        ->assertSessionHasErrors('country_id');
    expect(Settlement::query()->count())->toBe(0);

    $response = $this->post('/admin/geo/settlements', settlementForm([
        'name' => ['uk' => ' Київ ', 'en' => 'Kyiv'],
        'kind' => ['uk' => 'місто', 'en' => ''],
        'kind_short' => ['uk' => '', 'en' => ''],
    ]))->assertSessionHasNoErrors()->assertRedirect('/admin/geo/settlements');

    assertToast($response, 'success', 'Запис «Київ (Україна)» збережено.');

    $settlement = Settlement::query()->sole();
    expect($settlement->country_id)->toBe($this->ukraine->id)
        ->and($settlement->name->toArray())->toBe(['uk' => 'Київ', 'en' => 'Kyiv'])
        ->and($settlement->kind?->toArray())->toBe(['uk' => 'місто'])
        ->and($settlement->kind_short)->toBeNull();
});

it('needs the Ukrainian kind once a kind is entered', function () {
    $this->post('/admin/geo/settlements', settlementForm(['kind_short' => ['en' => 'c.']]))
        ->assertSessionHasErrors('kind_short.uk');
});

it('keeps the country, the region and the district consistent', function (Closure $fields, ?string $errorField) {
    $response = $this->post('/admin/geo/settlements', settlementForm($fields->call($this)));

    if ($errorField === null) {
        $response->assertSessionHasNoErrors();
        expect(Settlement::query()->count())->toBe(1);
    } else {
        $response->assertSessionHasErrors($errorField);
        expect(Settlement::query()->count())->toBe(0);
    }
})->with([
    'country, region and district' => [fn () => ['region_id' => $this->kyivRegion->id, 'district_id' => $this->brovarskyi->id], null],
    'country and region without a district' => [fn () => ['region_id' => $this->kyivRegion->id], null],
    'district without a region' => [fn () => ['district_id' => $this->brovarskyi->id], 'district_id'],
    'region of another country' => [fn () => ['country_id' => $this->poland->id, 'region_id' => $this->kyivRegion->id], 'region_id'],
    'district of another region' => [fn () => ['region_id' => $this->lvivRegion->id, 'district_id' => $this->brovarskyi->id], 'district_id'],
]);

it('rejects parents in the trash', function (string $field) {
    $parent = match ($field) {
        'country_id' => $this->poland,
        'region_id' => $this->lvivRegion,
        'district_id' => $this->boryspilskyi,
    };
    $parent->delete();

    $this->post('/admin/geo/settlements', settlementForm([
        'country_id' => $field === 'country_id' ? $this->poland->id : $this->ukraine->id,
        'region_id' => $field === 'region_id' ? $this->lvivRegion->id : ($field === 'district_id' ? $this->kyivRegion->id : null),
        'district_id' => $field === 'district_id' ? $this->boryspilskyi->id : null,
    ]))->assertSessionHasErrors($field);
})->with(['country_id', 'region_id', 'district_id']);

it('rejects a duplicate of an active settlement of the country', function (Closure $existing, Closure $new, bool $allowed) {
    Settlement::factory()->create($existing->call($this));

    $response = $this->post('/admin/geo/settlements', settlementForm($new->call($this)));

    if ($allowed) {
        $response->assertSessionHasNoErrors();
        expect(Settlement::query()->count())->toBe(2);
    } else {
        $response->assertSessionHasErrors('name.uk');
        expect(Settlement::query()->count())->toBe(1);
    }
})->with([
    'other district of the region' => [
        fn () => ['name' => ['uk' => 'Гора'], 'country_id' => $this->ukraine->id, 'region_id' => $this->kyivRegion->id, 'district_id' => $this->brovarskyi->id],
        fn () => ['name' => ['uk' => 'Гора'], 'region_id' => $this->kyivRegion->id, 'district_id' => $this->boryspilskyi->id],
        true,
    ],
    'same district, other case and spaces' => [
        fn () => ['name' => ['uk' => 'Гора'], 'country_id' => $this->ukraine->id, 'region_id' => $this->kyivRegion->id, 'district_id' => $this->brovarskyi->id],
        fn () => ['name' => ['uk' => ' гора '], 'region_id' => $this->kyivRegion->id, 'district_id' => $this->brovarskyi->id],
        false,
    ],
    'same region without a district' => [
        fn () => ['name' => ['uk' => 'Гора'], 'country_id' => $this->ukraine->id, 'region_id' => $this->kyivRegion->id, 'district_id' => $this->brovarskyi->id],
        fn () => ['name' => ['uk' => 'Гора'], 'region_id' => $this->kyivRegion->id],
        false,
    ],
    'other region without a district' => [
        fn () => ['name' => ['uk' => 'Гора'], 'country_id' => $this->ukraine->id, 'region_id' => $this->kyivRegion->id],
        fn () => ['name' => ['uk' => 'Гора'], 'region_id' => $this->lvivRegion->id],
        true,
    ],
    'both without a region' => [
        fn () => ['name' => ['uk' => 'Київ'], 'country_id' => $this->ukraine->id],
        fn () => ['name' => ['uk' => 'Київ']],
        false,
    ],
    'without a region and in a region' => [
        fn () => ['name' => ['uk' => 'Київ'], 'country_id' => $this->ukraine->id],
        fn () => ['name' => ['uk' => 'Київ'], 'region_id' => $this->kyivRegion->id],
        false,
    ],
]);

it('keeps the alternative names that differ from the name and from each other', function () {
    $form = settlementForm([
        'name' => ['uk' => 'Дніпро'],
        'aliases' => ['Днепр', 'Днепропетровск', '', 'днепр', 'Дніпро'],
    ]);

    $this->post('/admin/geo/settlements', $form)->assertSessionHasNoErrors();

    $settlement = Settlement::query()->sole();
    expect($settlement->aliases()->pluck('name')->all())->toBe(['Днепр', 'Днепропетровск']);

    $entries = Activity::query()->count();
    $this->put("/admin/geo/settlements/{$settlement->id}", $form)->assertSessionHasNoErrors();

    expect(Activity::query()->count())->toBe($entries);
});

it('takes at most 20 alternative names and 50 postal codes', function (string $field, Closure $values) {
    $this->post('/admin/geo/settlements', settlementForm([$field => $values()]))
        ->assertSessionHasErrors($field);

    expect(Settlement::query()->count())->toBe(0);
})->with([
    '21 alternative names' => ['aliases', fn () => array_map(fn (int $index) => "Назва {$index}", range(1, 21))],
    '51 postal codes' => ['postal_codes', fn () => array_map(fn (int $index) => ['code' => sprintf('%05d', $index), 'primary' => false], range(1, 51))],
]);

it('checks postal codes against the format of the country of the settlement', function (string $country, string $code, ?string $saved) {
    $response = $this->post('/admin/geo/settlements', settlementForm([
        'country_id' => match ($country) {
            'UA' => $this->ukraine->id,
            'PL' => $this->poland->id,
            default => Country::factory()->create(['code' => $country])->id,
        },
        'postal_codes' => [['code' => $code, 'primary' => true]],
    ]));

    if ($saved === null) {
        $response->assertSessionHasErrors('postal_codes.0.code');
        expect(Settlement::query()->count())->toBe(0);
    } else {
        $response->assertSessionHasNoErrors();
        expect(Settlement::query()->sole()->postalCodes()->pluck('code')->all())->toBe([$saved]);
    }
})->with([
    'Ukraine' => ['UA', '07400', '07400'],
    'Ukraine with spaces' => ['UA', ' 07400 ', '07400'],
    'Ukraine, four digits' => ['UA', '0740', null],
    'Ukraine, six digits' => ['UA', '074000', null],
    'Ukraine, a letter' => ['UA', '07400a', null],
    'Poland' => ['PL', '00-950', '00-950'],
    'Great Britain in lower case' => ['GB', 'sw1a 1aa', 'SW1A 1AA'],
    'starts with a hyphen' => ['GB', '-950', null],
    'one character' => ['GB', '1', null],
    'eleven characters' => ['GB', '12345678901', null],
]);

it('saves a postal code once per settlement and shares it between settlements', function () {
    $this->post('/admin/geo/settlements', settlementForm([
        'name' => ['uk' => 'Бровари'],
        'postal_codes' => [['code' => '07400', 'primary' => true], ['code' => '07400', 'primary' => false]],
    ]))->assertSessionHasNoErrors();
    $this->post('/admin/geo/settlements', settlementForm([
        'name' => ['uk' => 'Требухів'],
        'postal_codes' => [['code' => '07400', 'primary' => false]],
    ]))->assertSessionHasNoErrors();

    $brovary = Settlement::query()->where('name->uk', 'Бровари')->sole();
    $trebukhiv = Settlement::query()->where('name->uk', 'Требухів')->sole();

    expect($brovary->postalCodes()->pluck('code')->all())->toBe(['07400'])
        ->and($trebukhiv->postalCodes()->get(['code', 'is_primary'])->toArray())->toBe([['code' => '07400', 'is_primary' => true]]);
});

it('finds a settlement by an alternative name in any interface language without counting it for other languages', function (string $locale) {
    Settlement::factory()->create(['name' => ['uk' => 'Дніпро', 'en' => 'Dnipro'], 'country_id' => $this->ukraine->id])
        ->aliases()->create(['name' => 'Днепропетровск', 'position' => 1]);
    Settlement::factory()->create(['name' => ['uk' => 'Київ', 'en' => 'Kyiv'], 'country_id' => $this->ukraine->id]);

    $response = $this->withSession(['locale' => $locale])->get('/admin/geo/settlements?search=днепроп')->assertOk();

    expect(array_column($response->inertiaProps('items.data'), 'name'))->toBe([$locale === 'uk' ? 'Дніпро' : 'Dnipro'])
        ->and(array_filter($response->inertiaProps('otherLocaleCounts')))->toBe([]);
})->with(['uk', 'en']);

it('lists settlements with their kind and parents, sorted by name', function () {
    Settlement::factory()->city()->inRegion($this->kyivRegion)->create(['name' => ['uk' => 'Бровари']]);
    Settlement::factory()->inDistrict($this->boryspilskyi)->create(['name' => ['uk' => 'Гора'], 'kind' => ['uk' => 'село']]);
    Settlement::factory()->create(['name' => ['uk' => 'Варшава'], 'country_id' => $this->poland->id]);

    $response = $this->get('/admin/geo/settlements?sort=name&direction=desc')->assertOk();

    expect($response->inertiaProps('items.data'))->sequence(
        fn ($item) => $item->name->toBe('Гора')->kind->toBe('село')->district->toBe('Бориспільський')->region->toBe('Київська')->country->toBe('Україна'),
        fn ($item) => $item->name->toBe('Варшава')->kind->toBeNull()->district->toBeNull()->region->toBeNull()->country->toBe('Польща'),
        fn ($item) => $item->name->toBe('Бровари')->kind->toBe('місто')->district->toBeNull()->region->toBe('Київська'),
    );
});

it('filters settlements by their parents', function (Closure $filter, array $names) {
    Settlement::factory()->inRegion($this->kyivRegion)->create(['name' => ['uk' => 'Бровари']]);
    Settlement::factory()->inDistrict($this->boryspilskyi)->create(['name' => ['uk' => 'Гора']]);
    Settlement::factory()->inRegion($this->lvivRegion)->create(['name' => ['uk' => 'Стрий']]);
    Settlement::factory()->create(['name' => ['uk' => 'Варшава'], 'country_id' => $this->poland->id]);

    expect(listedSettlements(http_build_query(['filter' => $filter->call($this)])))->toBe($names);
})->with([
    'country' => [fn () => ['country' => (string) $this->poland->id], ['Варшава']],
    'region' => [fn () => ['region' => (string) $this->kyivRegion->id], ['Бровари', 'Гора']],
    'district' => [fn () => ['district' => (string) $this->boryspilskyi->id], ['Гора']],
    'country and a region of another country' => [fn () => ['country' => (string) $this->poland->id, 'region' => (string) $this->kyivRegion->id], []],
]);

it('shows a settlement with its parts and history', function () {
    $this->post('/admin/geo/settlements', settlementForm([
        'name' => ['uk' => 'Бровари', 'en' => 'Brovary'],
        'kind_short' => ['uk' => 'м.'],
        'region_id' => $this->kyivRegion->id,
        'aliases' => ['Бровары'],
        'postal_codes' => [['code' => '07400', 'primary' => false], ['code' => '07401', 'primary' => true]],
    ]))->assertSessionHasNoErrors();
    $settlement = Settlement::query()->sole();
    $this->app->instance(PermissionChecker::class, new FakePermissions(['geo.settlements.view', 'geo.settlements.update']));

    $this->get("/admin/geo/settlements/{$settlement->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Settlements/Show')
            ->where('title', 'м. Бровари (Київська)')
            ->where('settlement.name', ['uk' => 'Бровари', 'en' => 'Brovary'])
            ->where('settlement.kind_short', ['uk' => 'м.'])
            ->where('settlement.country', 'Україна')
            ->where('settlement.region', 'Київська')
            ->where('settlement.district', null)
            ->where('settlement.aliases', ['Бровары'])
            ->where('settlement.postal_codes', [['code' => '07400', 'primary' => false], ['code' => '07401', 'primary' => true]])
            ->has('history', 1)
            ->where('abilities', ['update' => true, 'delete' => false])
            ->where('editUrl', route('admin.geo.settlements.edit', $settlement)));
});

it('opens the form with the parents labelled for the lookups', function () {
    $settlement = Settlement::factory()->inDistrict($this->brovarskyi)->withPostalCodes(['07400'])
        ->create(['name' => ['uk' => 'Гора']]);
    $settlement->aliases()->create(['name' => 'Гірка', 'position' => 1]);

    $this->get("/admin/geo/settlements/{$settlement->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Settlements/Edit')
            ->where('title', 'Редагування: Гора')
            ->where('action', route('admin.geo.settlements.update', $settlement))
            ->where('settlement.country_id', $this->ukraine->id)
            ->where('settlement.region_id', $this->kyivRegion->id)
            ->where('settlement.district_id', $this->brovarskyi->id)
            ->where('settlement.aliases', ['Гірка'])
            ->where('settlement.postal_codes', [['code' => '07400', 'primary' => true]])
            ->where('choices.country', ['id' => $this->ukraine->id, 'label' => 'Україна (UA)', 'trashed' => false])
            ->where('choices.region', ['id' => $this->kyivRegion->id, 'label' => 'Київська', 'trashed' => false])
            ->where('choices.district', ['id' => $this->brovarskyi->id, 'label' => 'Броварський (Київська)', 'trashed' => false])
            ->has('lookupUrls', 3));
});

it('updates a settlement with its parts', function () {
    $settlement = Settlement::factory()->inRegion($this->kyivRegion)->withPostalCodes(['07400', '07401'])
        ->create(['name' => ['uk' => 'Бровари']]);

    $this->put("/admin/geo/settlements/{$settlement->id}", settlementForm([
        'name' => ['uk' => 'Бровари'],
        'region_id' => $this->kyivRegion->id,
        'district_id' => $this->brovarskyi->id,
        'postal_codes' => [['code' => '07400', 'primary' => false]],
    ]))->assertSessionHasNoErrors()->assertRedirect('/admin/geo/settlements');

    expect($settlement->refresh()->district_id)->toBe($this->brovarskyi->id)
        ->and($settlement->postalCodes()->get(['code', 'is_primary'])->toArray())->toBe([['code' => '07400', 'is_primary' => true]]);
});

it('does not open a settlement in the trash', function (string $suffix) {
    $settlement = Settlement::factory()->create();
    $settlement->delete();

    $this->get("/admin/geo/settlements/{$settlement->id}{$suffix}")->assertNotFound();
})->with(['show' => '', 'edit' => '/edit']);

it('opens the form of a new settlement', function () {
    $this->get('/admin/geo/settlements/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Settlements/Create')
            ->where('action', route('admin.geo.settlements.store'))
            ->where('choices', ['country' => null, 'region' => null, 'district' => null]));
});

it('names a settlement in the trash with its district and region', function () {
    $settlement = Settlement::factory()->city()->inDistrict($this->brovarskyi)->create(['name' => ['uk' => 'Бровари']]);
    $settlement->delete();

    $this->get('/admin/geo/settlements/trash')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('items.data.0.title', 'м. Бровари (Броварський, Київська)'));
});

it('reports an alternative name and a postal code at the line the form sent them from', function () {
    $this->post('/admin/geo/settlements', settlementForm([
        'aliases' => ['', str_repeat('а', 256)],
        'postal_codes' => [['code' => '', 'primary' => true], ['code' => '0740', 'primary' => false]],
    ]))
        ->assertSessionHasErrors(['aliases.1', 'postal_codes.1.code'])
        ->assertSessionDoesntHaveErrors(['aliases.0', 'postal_codes.0.code']);
});

it('drops postal codes left empty', function () {
    $this->post('/admin/geo/settlements', settlementForm([
        'postal_codes' => [['code' => '', 'primary' => true], ['code' => '07400', 'primary' => false]],
    ]))->assertSessionHasNoErrors();

    expect(Settlement::query()->sole()->postalCodes()->get(['code', 'is_primary'])->toArray())->toBe([['code' => '07400', 'is_primary' => true]]);
});

it('clears the region and the district that the form leaves out', function () {
    $settlement = Settlement::factory()->inDistrict($this->brovarskyi)->create(['name' => ['uk' => 'Гора']]);

    $this->put("/admin/geo/settlements/{$settlement->id}", ['name' => ['uk' => 'Гора'], 'country_id' => $this->poland->id])
        ->assertSessionHasNoErrors();

    expect($settlement->fresh()->only(['country_id', 'region_id', 'district_id']))
        ->toBe(['country_id' => $this->poland->id, 'region_id' => null, 'district_id' => null]);
});
