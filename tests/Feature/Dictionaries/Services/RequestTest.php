<?php

use App\Http\Requests\Admin\Dictionaries\ServiceRequest;
use App\Models\Currency;
use App\Models\Service;
use App\Support\Admin\PermissionChecker;
use Illuminate\Support\Facades\Route;
use Tests\Support\Admin\FakePermissions;

beforeEach(function () {
    adminTestRoutes(function () {
        Route::post('test-services', fn (ServiceRequest $request): array => $request->validated());
        Route::put('test-services/{service}', fn (ServiceRequest $request, Service $service): array => $request->validated());
    });
});

/**
 * A valid payload of a new service with the given changes.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function servicePayload(array $changes = []): array
{
    return [
        'name' => ['uk' => 'Експрес 12:00'],
        'code' => 'express-12',
        'scope' => 'domestic',
        'currency_id' => array_key_exists('currency_id', $changes) ? null : Currency::factory()->create()->id,
        'volumetric_factor' => 250,
        'show_in_widget' => false,
        'position' => 10,
        ...$changes,
    ];
}

it('accepts a code of small Latin letters, digits and single hyphens', function (string $code) {
    $this->postJson('/admin/test-services', servicePayload(['code' => $code]))
        ->assertOk()
        ->assertJsonPath('code', trim($code));
})->with(['express-city', 'a1', 'freight', ' standard ', str_repeat('a', 50)]);

it('rejects a code out of the format', function (mixed $code) {
    $this->postJson('/admin/test-services', servicePayload(['code' => $code]))
        ->assertJsonValidationErrors('code');
})->with(['Express', '1st', 'ex--city', 'city-', 'a', 'кур’єр', str_repeat('a', 51), '', null]);

it('rejects a code that an active service already has', function () {
    Service::factory()->create(['code' => 'standard']);

    $this->postJson('/admin/test-services', servicePayload(['code' => 'standard']))
        ->assertJsonValidationErrors('code');
});

it('asks for the scope and the currency', function () {
    $this->postJson('/admin/test-services', servicePayload(['scope' => null, 'currency_id' => null]))
        ->assertJsonValidationErrors(['scope', 'currency_id']);
});

it('accepts only a domestic or international scope', function () {
    $this->postJson('/admin/test-services', servicePayload(['scope' => 'international']))->assertOk();
    $this->postJson('/admin/test-services', servicePayload(['scope' => 'local']))->assertJsonValidationErrors('scope');
});

it('takes the volumetric factor written with a comma or a dot', function (mixed $factor, string $saved) {
    $this->postJson('/admin/test-services', servicePayload(['volumetric_factor' => $factor]))
        ->assertOk()
        ->assertJsonPath('volumetric_factor', $saved);
})->with([
    'whole' => ['250', '250'],
    'comma' => ['166,67', '166.67'],
    'dot' => ['166.67', '166.67'],
    'JSON number' => [166.67, '166.67'],
    'upper limit' => ['10000', '10000'],
]);

it('rejects a volumetric factor out of range or with more than two decimals', function (mixed $factor) {
    $this->postJson('/admin/test-services', servicePayload(['volumetric_factor' => $factor]))
        ->assertJsonValidationErrors('volumetric_factor');
})->with(['0', '-5', '10000,01', '250,125', 'abc', null]);

it('refuses a currency that is inactive or in the trash', function () {
    $inactive = Currency::factory()->inactive()->create(['code' => 'EUR']);

    $this->postJson('/admin/test-services', servicePayload(['currency_id' => $inactive->id]))
        ->assertJsonValidationErrors(['currency_id' => 'Вибраний запис недоступний.']);

    $service = Service::factory()->create(['code' => 'standard']);
    $trashed = Currency::factory()->create();
    $trashed->delete();

    $this->putJson("/admin/test-services/{$service->id}", servicePayload(['code' => 'standard', 'currency_id' => $trashed->id]))
        ->assertJsonValidationErrors('currency_id');
});

it('keeps the position a whole number from 0 to 9999', function (mixed $position, bool $valid) {
    $response = $this->postJson('/admin/test-services', servicePayload(['position' => $position]));

    $valid ? $response->assertOk() : $response->assertJsonValidationErrors('position');
})->with([
    'zero' => [0, true],
    'upper limit' => ['9999', true],
    'negative' => ['-1', false],
    'too big' => ['10000', false],
    'fraction' => ['1,5', false],
    'missing' => [null, false],
]);

it('asks whether the service shows in the widget', function () {
    $this->postJson('/admin/test-services', servicePayload(['show_in_widget' => true]))
        ->assertOk()
        ->assertJsonPath('show_in_widget', true);

    $this->postJson('/admin/test-services', servicePayload(['show_in_widget' => null]))
        ->assertJsonValidationErrors('show_in_widget');
});

it('refuses to change the code of a saved service', function () {
    $service = Service::factory()->create(['code' => 'standard']);

    $this->putJson("/admin/test-services/{$service->id}", servicePayload(['code' => 'standard']))->assertOk();
    $this->putJson("/admin/test-services/{$service->id}", servicePayload(['code' => 'standard-new']))
        ->assertJsonValidationErrors(['code' => 'Код не можна змінити після створення.']);
});

it('asks for the permission to create or edit services', function () {
    $service = Service::factory()->create();
    $payload = servicePayload(['code' => $service->code]);
    $this->app->instance(PermissionChecker::class, new FakePermissions([]));

    $this->postJson('/admin/test-services', $payload)->assertForbidden();
    $this->putJson("/admin/test-services/{$service->id}", $payload)->assertForbidden();
});
