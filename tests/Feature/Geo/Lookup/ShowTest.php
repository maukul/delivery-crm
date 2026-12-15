<?php

use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;

beforeEach(fn () => app()->setLocale('uk'));

it('labels a chosen value', function () {
    $region = Region::factory()->create(['name' => ['uk' => 'Київська']]);
    $settlement = Settlement::factory()->inRegion($region)->create(['name' => ['uk' => 'Бровари']]);

    $this->getJson(route('admin.geo.lookup.show', ['kind' => 'settlements', 'id' => $settlement->id]))
        ->assertOk()
        ->assertExactJson(['id' => $settlement->id, 'label' => 'Бровари (Київська)', 'trashed' => false]);
});

it('labels a value in the trash in full and marks it', function () {
    $region = Region::factory()->create(['name' => ['uk' => 'Київська']]);
    $settlement = Settlement::factory()->inRegion($region)->create(['name' => ['uk' => 'Бровари']]);
    $settlement->delete();
    $region->delete();

    $this->getJson(route('admin.geo.lookup.show', ['kind' => 'settlements', 'id' => $settlement->id]))
        ->assertOk()
        ->assertExactJson(['id' => $settlement->id, 'label' => 'Бровари (Київська)', 'trashed' => true]);
});

it('labels a value whose parent is in the trash in full', function () {
    $street = Street::factory()->create(['name' => ['uk' => 'Хрещатик']]);
    $street->streetType->update(['short_name' => ['uk' => 'вул.']]);
    $street->delete();
    $street->streetType->delete();

    $this->getJson(route('admin.geo.lookup.show', ['kind' => 'streets', 'id' => $street->id]))
        ->assertOk()
        ->assertJsonPath('label', 'вул. Хрещатик')
        ->assertJsonPath('trashed', true);
});

it('answers not found for a value that does not exist', function () {
    $this->getJson(route('admin.geo.lookup.show', ['kind' => 'regions', 'id' => 999999]))->assertNotFound();
});
