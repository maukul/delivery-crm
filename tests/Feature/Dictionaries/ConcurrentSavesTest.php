<?php

use App\Actions\Trash\RestoreFromTrash;
use App\Models\CargoType;
use App\Models\Currency;
use App\Models\DeliveryType;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    app()->setLocale('uk');

    $this->euro = Currency::factory()->create(['code' => 'EUR', 'name' => ['uk' => 'Євро'], 'rate' => '44.5']);
});

/**
 * The form of a service with this currency.
 *
 * @return array<string, mixed>
 */
function serviceForm(Currency $currency): array
{
    return [
        'name' => ['uk' => 'Нова'],
        'scope' => 'domestic',
        'currency_id' => $currency->id,
        'volumetric_factor' => '250',
        'show_in_widget' => false,
        'position' => 10,
    ];
}

/**
 * Another request turns the currency off right after this one has checked it.
 */
function turnedOffAfterTheCheck(Currency $currency): void
{
    meanwhile(['select exists', 'from "currencies"'], fn () => Currency::query()->findOrFail($currency->id)->update(['is_active' => false]));
}

dataset('lost currencies', [
    'in the trash' => [fn () => trashedAfterTheCheck($this->euro, 'select exists')],
    'inactive' => [fn () => turnedOffAfterTheCheck($this->euro)],
]);

it('does not create a service with a currency lost after the check', function (Closure $lose) {
    $lose->call($this);

    $this->post('/admin/services', ['code' => 'express-12', ...serviceForm($this->euro)])
        ->assertSessionHasErrors(['currency_id' => 'Вибраний запис недоступний.']);

    expect(Service::query()->count())->toBe(0);
})->with('lost currencies');

it('does not change a service to a currency lost after the check', function (Closure $lose) {
    $service = Service::factory()->create(['name' => ['uk' => 'Стандарт']]);
    $current = $service->currency_id;
    $lose->call($this);

    $this->put("/admin/services/{$service->id}", serviceForm($this->euro))
        ->assertSessionHasErrors(['currency_id' => 'Вибраний запис недоступний.']);

    expect($service->fresh())
        ->currency_id->toBe($current)
        ->name->get('uk')->toBe('Стандарт');
})->with('lost currencies');

it('keeps the currency as it is until the service is saved', function () {
    $service = Service::factory()->create();
    $locked = [];
    DB::listen(function (QueryExecuted $query) use (&$locked): void {
        // Unlike `for key share`, it also holds off turning the currency off.
        if (str_contains($query->sql, 'from "currencies"') && str_ends_with($query->sql, 'for share')) {
            $locked[] = DB::transactionLevel();
        }
    });
    $outside = DB::transactionLevel();

    $this->post('/admin/services', ['code' => 'express-12', ...serviceForm($this->euro)])->assertSessionHasNoErrors();
    $this->put("/admin/services/{$service->id}", serviceForm($this->euro))->assertSessionHasNoErrors();

    expect($locked)->toBe([$outside + 1, $outside + 1]);
});

it('keeps the currency as it is until the service returns from the trash', function () {
    $service = Service::factory()->for($this->euro)->create();
    $service->delete();
    $queries = [];
    DB::listen(function (QueryExecuted $query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    app(RestoreFromTrash::class)->handle(Service::class, $service->id);

    $locked = array_find_key($queries, fn (string $sql): bool => str_contains($sql, 'from "currencies"') && str_ends_with($sql, 'for share'));
    $restored = array_find_key($queries, fn (string $sql): bool => str_starts_with($sql, 'update "services"'));

    expect($locked)->not->toBeNull()
        ->and($restored)->toBeGreaterThan($locked);
});

it('does not turn off a currency that a service took after the check', function () {
    meanwhile(['count(*)', 'from "services"'], fn () => Service::factory()->for($this->euro)->create());

    $this->put("/admin/currencies/{$this->euro->id}", ['name' => ['uk' => 'Нова'], 'rate' => '45', 'is_active' => false])
        ->assertSessionHasErrors(['is_active' => 'Валюту використовує 1 активна послуга.']);

    expect($this->euro->fresh())
        ->is_active->toBeTrue()
        ->name->get('uk')->toBe('Євро');
});

it('does not save a record that went to the trash after the form was checked', function (string $resource, Closure $build, Closure $form) {
    /** @var Model $record */
    $record = $build->call($this);
    trashedAfterTheCheck($record, 'select *');

    $this->put("/admin/{$resource}/{$record->getKey()}", ['name' => ['uk' => 'Нова'], ...$form->call($this)])->assertNotFound();

    expect($record->fresh())->trashed()->toBeTrue()->getAttribute('name')->get('uk')->not->toBe('Нова');
})->with([
    'service' => ['services', fn () => Service::factory()->create(), fn () => serviceForm($this->euro)],
    'currency' => ['currencies', fn () => $this->euro, fn () => ['rate' => '45', 'is_active' => true]],
    'delivery type' => ['delivery-types', fn () => DeliveryType::factory()->create(), fn () => []],
    'cargo type' => ['cargo-types', fn () => CargoType::factory()->create(), fn () => []],
]);
