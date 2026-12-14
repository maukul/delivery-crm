<?php

use App\Http\Requests\Admin\Dictionaries\CurrencyRequest;
use App\Models\Currency;
use App\Models\Service;
use App\Support\Admin\PermissionChecker;
use Illuminate\Support\Facades\Route;
use Tests\Support\Admin\FakePermissions;

beforeEach(function () {
    adminTestRoutes(function () {
        Route::post('test-currencies', fn (CurrencyRequest $request): array => $request->validated());
        Route::put('test-currencies/{currency}', fn (CurrencyRequest $request, Currency $currency): array => $request->validated());
    });
});

/**
 * A valid payload of a new currency with the given changes.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function currencyPayload(array $changes = []): array
{
    return [
        'name' => ['uk' => 'Долар США'],
        'code' => 'USD',
        'rate' => '41.2345',
        'is_active' => true,
        ...$changes,
    ];
}

it('keeps the code in capital letters without the spaces around it', function (string $code) {
    $this->postJson('/admin/test-currencies', currencyPayload(['code' => $code]))
        ->assertOk()
        ->assertJsonPath('code', 'USD');
})->with(['usd', ' USD ', "\tuSd\n"]);

it('rejects a code that is not three Latin letters', function (mixed $code) {
    $this->postJson('/admin/test-currencies', currencyPayload(['code' => $code]))
        ->assertJsonValidationErrors('code');
})->with(['US', 'USDT', 'U5D', 'ДОЛ', 'ßSD', '', null]);

it('rejects a code that an active currency already has', function () {
    Currency::factory()->create(['code' => 'USD']);

    $this->postJson('/admin/test-currencies', currencyPayload(['code' => 'usd']))
        ->assertJsonValidationErrors('code');
});

it('takes the code of a currency in the trash', function () {
    Currency::factory()->create(['code' => 'USD'])->delete();

    $this->postJson('/admin/test-currencies', currencyPayload())->assertOk();
});

it('accepts a rate written with a comma or a dot and up to six decimals', function (mixed $rate, string $saved) {
    $this->postJson('/admin/test-currencies', currencyPayload(['rate' => $rate]))
        ->assertOk()
        ->assertJsonPath('rate', $saved);
})->with([
    'comma' => ['41,234567', '41.234567'],
    'dot' => ['41.234567', '41.234567'],
    'smallest' => ['0,000001', '0.000001'],
    'smallest as a JSON number' => [0.000001, '0.000001'],
    'JSON number' => [41.234567, '41.234567'],
    'whole JSON number' => [42, '42'],
    'thousands apart' => ['1 234,5', '1234.5'],
    'just below the limit' => ['999999.999999', '999999.999999'],
]);

it('rejects a rate out of range, with more than six decimals or not a number', function (mixed $rate) {
    $this->postJson('/admin/test-currencies', currencyPayload(['rate' => $rate]))
        ->assertJsonValidationErrors('rate');
})->with([
    'zero' => ['0'],
    'negative' => ['-1'],
    'text' => ['abc'],
    'empty' => [''],
    'missing' => [null],
    'seven decimals' => ['41,2345678'],
    'seven decimals as a JSON number' => [41.2345678],
    'a million' => ['1000000'],
]);

it('keeps the code of a saved currency', function (array $changes) {
    $currency = Currency::factory()->create(['code' => 'USD']);

    $this->putJson("/admin/test-currencies/{$currency->id}", [...currencyPayload($changes)])
        ->assertOk();
})->with([
    'the same code' => [['code' => 'USD']],
    'the same code in small letters' => [['code' => 'usd']],
]);

it('saves a currency when the form sends no code', function () {
    $currency = Currency::factory()->create(['code' => 'USD']);
    $payload = currencyPayload();
    unset($payload['code']);

    $this->putJson("/admin/test-currencies/{$currency->id}", $payload)
        ->assertOk()
        ->assertJsonMissingPath('code');
});

it('refuses to change the code of a saved currency', function () {
    $currency = Currency::factory()->create(['code' => 'USD']);

    $this->putJson("/admin/test-currencies/{$currency->id}", currencyPayload(['code' => 'EUR']))
        ->assertJsonValidationErrors(['code' => 'Код не можна змінити після створення.']);
});

it('keeps the rate of the base currency at one', function (mixed $rate) {
    $base = Currency::factory()->base()->create();

    $this->putJson("/admin/test-currencies/{$base->id}", currencyPayload(['code' => 'UAH', 'rate' => $rate]))
        ->assertOk();
})->with(['1', '1.0', '1.000000', 1]);

it('refuses another rate for the base currency', function () {
    $base = Currency::factory()->base()->create();

    $this->putJson("/admin/test-currencies/{$base->id}", currencyPayload(['code' => 'UAH', 'rate' => '2']))
        ->assertJsonValidationErrors(['rate' => 'Курс базової валюти завжди 1.']);
});

it('keeps the base currency active', function () {
    $base = Currency::factory()->base()->create();

    $this->putJson("/admin/test-currencies/{$base->id}", currencyPayload(['code' => 'UAH', 'rate' => '1', 'is_active' => false]))
        ->assertJsonValidationErrors(['is_active' => 'Базова валюта завжди активна.']);
});

it('applies the rules of the base currency when the hryvnia is created', function () {
    $this->post('/admin/currencies', currencyPayload(['code' => ' uah ', 'name' => ['uk' => 'Гривня'], 'rate' => '41', 'is_active' => false]))
        ->assertSessionHasErrors([
            'rate' => 'Курс базової валюти завжди 1.',
            'is_active' => 'Базова валюта завжди активна.',
        ]);

    expect(Currency::query()->count())->toBe(0);

    $this->post('/admin/currencies', currencyPayload(['code' => 'UAH', 'name' => ['uk' => 'Гривня'], 'rate' => '1']))
        ->assertSessionHasNoErrors();

    expect(Currency::query()->sole()->isBase())->toBeTrue();
});

it('refuses to turn off a currency that active services use', function () {
    $currency = Currency::factory()->create(['code' => 'EUR']);
    Service::factory()->for($currency)->create();

    $this->putJson("/admin/test-currencies/{$currency->id}", currencyPayload(['code' => 'EUR', 'is_active' => false]))
        ->assertJsonValidationErrors(['is_active' => 'Валюту використовує 1 активна послуга.']);
});

it('turns off a currency whose services are all in the trash', function () {
    $currency = Currency::factory()->create(['code' => 'EUR']);
    Service::factory()->for($currency)->create()->delete();

    $this->putJson("/admin/test-currencies/{$currency->id}", currencyPayload(['code' => 'EUR', 'is_active' => false]))
        ->assertOk()
        ->assertJsonPath('is_active', false);
});

it('asks for the permission to create or edit currencies', function () {
    $currency = Currency::factory()->create();
    $this->app->instance(PermissionChecker::class, new FakePermissions([]));

    $this->postJson('/admin/test-currencies', currencyPayload())->assertForbidden();
    $this->putJson("/admin/test-currencies/{$currency->id}", currencyPayload(['code' => $currency->code]))->assertForbidden();

    $this->app->instance(PermissionChecker::class, new FakePermissions(['currencies.create', 'currencies.update']));

    $this->postJson('/admin/test-currencies', currencyPayload())->assertOk();
    $this->putJson("/admin/test-currencies/{$currency->id}", currencyPayload(['code' => $currency->code]))->assertOk();
});
