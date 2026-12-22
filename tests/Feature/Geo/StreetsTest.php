<?php

use App\Models\Geo\Country;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

beforeEach(function () {
    app()->setLocale('uk');

    $this->ukraine = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);
    $this->kyivRegion = Region::factory()->for($this->ukraine)->create(['name' => ['uk' => 'Київська']]);
    $this->brovary = Settlement::factory()->city()->inRegion($this->kyivRegion)->create(['name' => ['uk' => 'Бровари']]);
    $this->kyiv = Settlement::factory()->create(['name' => ['uk' => 'Київ'], 'country_id' => $this->ukraine->id]);
    $this->street = StreetType::factory()->create(['name' => ['uk' => 'вулиця', 'en' => 'street'], 'short_name' => ['uk' => 'вул.', 'en' => 'st.']]);
    $this->avenue = StreetType::factory()->create(['name' => ['uk' => 'проспект'], 'short_name' => ['uk' => 'просп.']]);
});

/**
 * The form of a street with the given fields over a minimal valid one.
 *
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function streetForm(array $fields = []): array
{
    return [
        'name' => ['uk' => 'Шевченка'],
        'settlement_id' => test()->brovary->id,
        'street_type_id' => test()->street->id,
        'postal_code' => null,
        ...$fields,
    ];
}

it('creates a street type and returns to the list with a toast', function () {
    $response = $this->post('/admin/geo/street-types', [
        'name' => ['uk' => ' площа ', 'en' => 'square'],
        'short_name' => ['uk' => 'пл.', 'en' => 'sq.'],
    ])->assertSessionHasNoErrors()->assertRedirect('/admin/geo/street-types');

    assertToast($response, 'success', 'Запис «площа» збережено.');

    expect(StreetType::query()->where('name->uk', 'площа')->sole()->short_name->toArray())->toBe(['uk' => 'пл.', 'en' => 'sq.']);
});

it('keeps the name and the short name of a street type unique', function (array $form, string $field) {
    $this->post('/admin/geo/street-types', $form)->assertSessionHasErrors($field);

    expect(StreetType::query()->count())->toBe(2);
})->with([
    'short name in another case' => [['name' => ['uk' => 'вуличка'], 'short_name' => ['uk' => 'Вул.']], 'short_name.uk'],
    'name with spaces' => [['name' => ['uk' => ' Вулиця '], 'short_name' => ['uk' => 'в.']], 'name.uk'],
    'no short name' => [['name' => ['uk' => 'площа']], 'short_name.uk'],
]);

it('takes the names of a street type in the trash and saves a type under its own names', function () {
    StreetType::factory()->create(['name' => ['uk' => 'площа'], 'short_name' => ['uk' => 'пл.']])->delete();

    $this->post('/admin/geo/street-types', ['name' => ['uk' => 'площа'], 'short_name' => ['uk' => 'пл.']])
        ->assertSessionHasNoErrors();
    $this->put("/admin/geo/street-types/{$this->street->id}", ['name' => ['uk' => 'Вулиця'], 'short_name' => ['uk' => 'Вул.']])
        ->assertSessionHasNoErrors();

    expect($this->street->refresh()->short_name->get('uk'))->toBe('Вул.');
});

it('lists street types with their short names, sorted by name', function () {
    $response = $this->get('/admin/geo/street-types?sort=name&direction=desc')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Geo/StreetTypes/Index'));

    expect(array_map(fn (array $item) => [$item['name'], $item['short_name']], $response->inertiaProps('items.data')))
        ->toBe([['проспект', 'просп.'], ['вулиця', 'вул.']]);
});

it('shows a street type and opens its form', function () {
    $this->get("/admin/geo/street-types/{$this->street->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/StreetTypes/Show')
            ->where('title', 'вулиця (вул.)')
            ->where('streetType', ['name' => ['uk' => 'вулиця', 'en' => 'street'], 'short_name' => ['uk' => 'вул.', 'en' => 'st.']])
            ->has('history', 1));

    $this->get("/admin/geo/street-types/{$this->street->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/StreetTypes/Edit')
            ->where('action', route('admin.geo.street-types.update', $this->street))
            ->where('streetType', ['name' => ['uk' => 'вулиця', 'en' => 'street'], 'short_name' => ['uk' => 'вул.', 'en' => 'st.']]));
});

it('creates a street in a settlement and returns to the list with a toast', function () {
    $response = $this->post('/admin/geo/streets', streetForm(['name' => ['uk' => ' Хрещатик '], 'postal_code' => ' 07400 ']))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/geo/streets');

    assertToast($response, 'success', 'Запис «вул. Хрещатик» збережено.');

    expect(Street::query()->sole()->only(['settlement_id', 'street_type_id', 'postal_code']))
        ->toBe(['settlement_id' => $this->brovary->id, 'street_type_id' => $this->street->id, 'postal_code' => '07400']);
});

it('needs a settlement for a street', function () {
    $this->post('/admin/geo/streets', streetForm(['settlement_id' => null]))
        ->assertSessionHasErrors('settlement_id');

    expect(Street::query()->count())->toBe(0);
});

it('rejects a settlement or a street type in the trash', function (string $field) {
    $record = $field === 'settlement_id' ? $this->kyiv : $this->avenue;
    $record->delete();

    $this->post('/admin/geo/streets', streetForm([$field => $record->id]))->assertSessionHasErrors($field);
})->with(['settlement_id', 'street_type_id']);

it('keeps the name of a street unique in its settlement among streets of the same type', function (Closure $fields, bool $allowed) {
    Street::factory()->for($this->brovary)->for($this->street)->create(['name' => ['uk' => 'Шевченка']]);
    Street::factory()->for($this->brovary)->create(['name' => ['uk' => 'Майдан'], 'street_type_id' => null]);

    $response = $this->post('/admin/geo/streets', streetForm($fields->call($this)));

    if ($allowed) {
        $response->assertSessionHasNoErrors();
        expect(Street::query()->count())->toBe(3);
    } else {
        $response->assertSessionHasErrors('name.uk');
        expect(Street::query()->count())->toBe(2);
    }
})->with([
    'same type, other case' => [fn () => ['name' => ['uk' => ' шевченка ']], false],
    'without a type, like another without a type' => [fn () => ['name' => ['uk' => 'Майдан'], 'street_type_id' => null], false],
    'other type' => [fn () => ['street_type_id' => $this->avenue->id], true],
    'other settlement' => [fn () => ['settlement_id' => $this->kyiv->id], true],
    'without a type, like one with a type' => [fn () => ['street_type_id' => null], true],
]);

it('saves a street under its own name', function () {
    $street = Street::factory()->for($this->brovary)->for($this->street)->create(['name' => ['uk' => 'Шевченка']]);

    $this->put("/admin/geo/streets/{$street->id}", streetForm(['name' => ['uk' => 'ШЕВЧЕНКА']]))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/geo/streets');

    expect($street->refresh()->name->get('uk'))->toBe('ШЕВЧЕНКА');
});

it('checks the postal code of a street against the country of its settlement', function (string $country, string $code, ?string $saved) {
    $settlement = $country === 'UA'
        ? $this->brovary
        : Settlement::factory()->for(Country::factory()->create(['code' => $country]))->create();

    $response = $this->post('/admin/geo/streets', streetForm(['settlement_id' => $settlement->id, 'postal_code' => $code]));

    if ($saved === null) {
        $response->assertSessionHasErrors('postal_code');
        expect(Street::query()->count())->toBe(0);
    } else {
        $response->assertSessionHasNoErrors();
        expect(Street::query()->sole()->postal_code)->toBe($saved);
    }
})->with([
    'Ukraine' => ['UA', '07400', '07400'],
    'Ukraine, four digits' => ['UA', '0740', null],
    'Ukraine, the code of Poland' => ['UA', '00-950', null],
    'Poland' => ['PL', '00-950', '00-950'],
    'Great Britain in lower case' => ['GB', 'sw1a 1aa', 'SW1A 1AA'],
    'one character' => ['GB', '1', null],
]);

it('lists streets with their type, settlement and postal code, and filters them', function (array $filter, array $names) {
    Street::factory()->for($this->brovary)->for($this->street)->create(['name' => ['uk' => 'Шевченка'], 'postal_code' => '07400']);
    Street::factory()->for($this->brovary)->create(['name' => ['uk' => 'Майдан'], 'street_type_id' => null]);
    Street::factory()->for($this->kyiv)->for($this->avenue)->create(['name' => ['uk' => 'Перемоги']]);

    $query = http_build_query(['filter' => array_map(fn (string $key) => (string) $this->{$key}->id, $filter)]);
    $response = $this->get('/admin/geo/streets?'.$query)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Geo/Streets/Index'));

    expect(array_column($response->inertiaProps('items.data'), 'name'))->toBe($names);
})->with([
    'all' => [[], ['Майдан', 'Перемоги', 'Шевченка']],
    'settlement' => [['settlement' => 'brovary'], ['Майдан', 'Шевченка']],
    'type' => [['type' => 'avenue'], ['Перемоги']],
    'settlement and type' => [['settlement' => 'kyiv', 'type' => 'street'], []],
]);

it('shows the columns of a street on the list', function () {
    Street::factory()->for($this->brovary)->for($this->street)->create(['name' => ['uk' => 'Шевченка'], 'postal_code' => '07400']);

    $response = $this->get('/admin/geo/streets')->assertOk();

    expect($response->inertiaProps('items.data.0'))
        ->name->toBe('Шевченка')
        ->type->toBe('вул.')
        ->settlement->toBe('м. Бровари (Київська)')
        ->postal_code->toBe('07400');
});

it('shows a street with its settlement and type', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions(['geo.streets.view', 'geo.streets.delete']));
    $street = Street::factory()->for($this->brovary)->for($this->street)->create(['name' => ['uk' => 'Хрещатик'], 'postal_code' => '07400']);

    $this->get("/admin/geo/streets/{$street->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Streets/Show')
            ->where('title', 'вул. Хрещатик')
            ->where('street.name', $street->name->toArray())
            ->where('street.type', 'вулиця')
            ->where('street.settlement', 'м. Бровари (Київська)')
            ->where('street.postal_code', '07400')
            ->where('history.0.changes.1', ['field' => 'Населений пункт', 'old' => null, 'new' => 'м. Бровари (Київська)'])
            ->where('abilities', ['update' => false, 'delete' => true]));
});

it('opens the form of a street with its settlement and type labelled for the lookups', function () {
    $street = Street::factory()->for($this->brovary)->for($this->street)->create(['name' => ['uk' => 'Хрещатик']]);

    $this->get("/admin/geo/streets/{$street->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Streets/Edit')
            ->where('title', 'Редагування: вул. Хрещатик')
            ->where('street.settlement_id', $this->brovary->id)
            ->where('street.street_type_id', $this->street->id)
            ->where('choices.settlement', ['id' => $this->brovary->id, 'label' => 'м. Бровари (Київська)', 'trashed' => false])
            ->where('choices.type', ['id' => $this->street->id, 'label' => 'вулиця (вул.)', 'trashed' => false])
            ->where('lookupUrls', [
                'settlement' => route('admin.geo.lookup.search', ['kind' => 'settlements']),
                'type' => route('admin.geo.lookup.search', ['kind' => 'street-types']),
            ]));
});

it('does not open a street or a street type in the trash', function (string $resource, string $suffix) {
    $record = $resource === 'streets' ? Street::factory()->create() : StreetType::factory()->create();
    $record->delete();

    $this->get("/admin/geo/{$resource}/{$record->id}{$suffix}")->assertNotFound();
})->with(['streets', 'street-types'])->with(['show' => '', 'edit' => '/edit']);

it('opens the forms of a new street type and a new street', function () {
    $this->get('/admin/geo/street-types/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/StreetTypes/Create')
            ->where('action', route('admin.geo.street-types.store')));

    $this->get('/admin/geo/streets/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Streets/Create')
            ->where('action', route('admin.geo.streets.store'))
            ->where('choices', ['settlement' => null, 'type' => null]));
});

it('takes a street left without a type as a street without one', function () {
    $street = Street::factory()->for($this->brovary)->create(['name' => ['uk' => 'Шевченка'], 'street_type_id' => $this->street->id]);

    $this->put("/admin/geo/streets/{$street->id}", ['name' => ['uk' => 'Шевченка'], 'settlement_id' => $this->brovary->id])
        ->assertSessionHasNoErrors();

    expect($street->fresh()->street_type_id)->toBeNull();
});
