<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['app.debug' => false]);
});

/**
 * Headers of a visit made by the Inertia client of the current build.
 *
 * @return array<string, string>
 */
function inertiaVisitHeaders(): array
{
    return [
        'X-Inertia' => 'true',
        'X-Requested-With' => 'XMLHttpRequest',
        'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(Request::create('/admin')),
    ];
}

it('renders the error page with the code and its group', function (string $method, string $uri, int $status, string $group) {
    $this->call($method, $uri)
        ->assertStatus($status)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Error')
            ->where('status', $status)
            ->where('group', $group)
            ->where('homeUrl', '/admin')
            ->where('app.name', 'Delivery CRM')
            ->where('app.version', config('app.version'))
            ->missing('menu')
            ->missing('breadcrumbs'));
})->with([
    'forbidden' => ['GET', '/admin/test/403', 403, 'client'],
    'not found' => ['GET', '/admin/does-not-exist', 404, 'client'],
    'method not allowed' => ['GET', '/admin/test/post-only', 405, 'client'],
    'gone' => ['GET', '/admin/test/410', 410, 'client'],
    'server error' => ['GET', '/admin/test/500', 500, 'server'],
    'maintenance' => ['GET', '/admin/test/503', 503, 'server'],
]);

it('renders the error page for an Inertia visit too', function () {
    $this->withHeaders(inertiaVisitHeaders())
        ->get('/admin/test/403')
        ->assertStatus(403)
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'Admin/Error')
        ->assertJsonPath('props.status', 403);
});

it('speaks the language of the session', function () {
    $this->withSession(['locale' => 'ru'])
        ->get('/admin/test/403')
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'ru'));

    expect(app()->getLocale())->toBe('ru');
});

it('speaks the language of the cookie when the session is not started', function () {
    $this->withUnencryptedCookie('admin_locale', 'en')
        ->get('/admin/does-not-exist')
        ->assertNotFound()
        ->assertSee('<html lang="en">', escape: false)
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

it('falls back to Ukrainian without a session language or a valid cookie', function (?string $cookie) {
    app()->setLocale('en');

    $request = $this;

    if ($cookie !== null) {
        $request = $request->withUnencryptedCookie('admin_locale', $cookie);
    }

    $request->get('/admin/does-not-exist')
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'uk'));
})->with([
    'no cookie' => [null],
    'unknown language' => ['de'],
]);

it('shows the Ukrainian maintenance page while the application is down', function () {
    $this->app->maintenanceMode()->activate([]);

    try {
        $this->withUnencryptedCookie('admin_locale', 'en')
            ->get('/admin')
            ->assertStatus(503)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Error')
                ->where('status', 503)
                ->where('locale', 'uk'));
    } finally {
        $this->app->maintenanceMode()->deactivate();
    }
});

it('leaves out the exception details when debugging is off', function () {
    $this->get('/admin/test/500')
        ->assertStatus(500)
        ->assertDontSee('secret-detail')
        ->assertDontSee(base_path())
        ->assertDontSee('RuntimeException');

    $this->withHeaders(inertiaVisitHeaders())
        ->get('/admin/test/500')
        ->assertStatus(500)
        ->assertDontSee('secret-detail')
        ->assertDontSee('RuntimeException');
});

it('shows the framework debug page for a server error while debugging', function () {
    config(['app.debug' => true]);

    $this->get('/admin/test/500')
        ->assertStatus(500)
        ->assertSee('secret-detail');
});

it('leaves validation redirects and JSON responses alone', function () {
    $this->from('/admin/test/probe')
        ->post('/admin/test/validated')
        ->assertRedirect('/admin/test/probe')
        ->assertSessionHasErrors('name');

    $this->getJson('/admin/test/403')
        ->assertForbidden()
        ->assertJsonStructure(['message']);
});

it('leaves error pages outside the admin area alone', function () {
    $this->get('/does-not-exist')
        ->assertNotFound()
        ->assertDontSee('Admin/Error');
});
