<?php

use App\Support\Admin\PermissionChecker;
use Pest\Browser\Api\AwaitableWebpage;

/**
 * Send a PATCH to the probe page the way the admin client does and return the status.
 */
function patchProbe(AwaitableWebpage $page): int
{
    $url = route('admin.test.probe.update', absolute: false);

    return $page->script(<<<JS
        (async () => {
            const cookie = document.cookie.split('; ').find((part) => part.startsWith('XSRF-TOKEN='));
            const token = cookie ? decodeURIComponent(cookie.split('=')[1]) : '';
            const response = await fetch('{$url}', {
                method: 'PATCH',
                headers: { 'X-XSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
            });

            return response.status;
        })()
        JS);
}

function visitProbe(): AwaitableWebpage
{
    return visit(route('admin.test.probe', absolute: false))->assertSee('Probe page');
}

it('skips the csrf check by default', function () {
    $page = visitProbe();

    $this->expireXsrfCookie($page);

    expect(patchProbe($page))->toBe(204);
});

it('checks the csrf token with withCsrf even though the browser sends fetch metadata', function () {
    $this->withCsrf();

    $page = visitProbe();

    expect(patchProbe($page))->toBe(204);

    $this->expireXsrfCookie($page);

    expect(patchProbe($page))->toBe(419);
});

it('counts the requests that change data', function () {
    $this->countRequests();

    $page = visitProbe();

    patchProbe($page);
    patchProbe($page);

    expect($this->requestCount('PATCH', route('admin.test.probe.update', absolute: false)))->toBe(2)
        ->and($this->requestCount('GET', route('admin.test.probe', absolute: false)))->toBe(0);
});

it('cuts the network and brings it back', function () {
    $page = visitProbe();

    $this->goOffline($page);

    expect($page->script('fetch(location.href).then(() => "ok", () => "failed")'))->toBe('failed');

    $this->goOnline($page);

    expect($page->script('fetch(location.href).then(() => "ok", () => "failed")'))->toBe('ok');
});

it('grants only the listed permissions with actingWithPermissions', function () {
    $this->actingWithPermissions(['countries.restore']);

    $can = app(PermissionChecker::class);

    expect($can->allows('countries.restore'))->toBeTrue()
        ->and($can->allows('countries.force-delete'))->toBeFalse();
});
