<?php

use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\Support\Browser\BrowserAssertions;

/**
 * Texts of the visible messages, top to bottom.
 *
 * @return list<string>
 */
function visibleToasts(AwaitableWebpage|PendingAwaitablePage $page): array
{
    return $page->script(<<<'JS'
        Array.from(document.querySelectorAll('li[data-tone]'))
            .sort((first, second) => first.getBoundingClientRect().top - second.getBoundingClientRect().top)
            .map((toast) => toast.querySelector('[class*="flex-1"]').textContent.replace(/^[^:]+:\s*/, '').trim())
        JS);
}

it('shows each tone with its icon and text and reads it out', function () {
    $page = visit(route('admin.test.toasts', absolute: false));

    $page->script(<<<'JS'
        window.__announced = [];
        new MutationObserver(() => {
            document.querySelectorAll('[role="alert"][aria-live]').forEach((region) => {
                const text = region.textContent.trim();

                if (text !== '' && !window.__announced.includes(text)) {
                    window.__announced.push(text);
                }
            });
        }).observe(document.body, { childList: true, subtree: true, characterData: true });
        JS);

    $page->click('[data-send="success"]')
        ->assertSee('late1 success 1')
        ->click('[data-send="info"]')
        ->assertSee('late2 info 1');

    $page->click('[data-send="warning,error"]')
        ->assertSee('late3 error 2');

    expect(visibleToasts($page))->toBe(['late3 error 2', 'late3 warning 1', 'late2 info 1']);

    foreach (['error', 'warning', 'info'] as $tone) {
        $page->assertPresent("li[data-tone=\"{$tone}\"] svg.lucide");
    }

    $page->wait(0.5);

    $announced = implode(' | ', $page->script('window.__announced'));

    expect($announced)->toContain('late1 success 1')
        ->toContain('late2 info 1')
        ->toContain('Попередження: late3 warning 1')
        ->toContain('Помилка: late3 error 2');

    BrowserAssertions::assertConsoleClean($page);
});

it('hides success and information after five seconds and keeps warnings', function () {
    $page = visit(route('admin.test.toasts', ['tones' => 'info,warning'], absolute: false));

    $page->assertSee('first info 1')
        ->wait(4);

    expect(visibleToasts($page))->toBe(['first warning 2', 'first info 1']);

    $page->wait(1.6);

    expect(visibleToasts($page))->toBe(['first warning 2']);
});

it('keeps a message while the pointer or focus is on it and errors until closed', function () {
    $page = visit(route('admin.test.toasts', ['tones' => 'success,info,error'], absolute: false));

    $page->assertSee('first error 3')
        ->hover('li[data-tone="success"]');

    $page->script('document.querySelector(\'li[data-tone="info"]\').focus()');

    $page->wait(6);

    expect(visibleToasts($page))->toBe(['first error 3', 'first info 2', 'first success 1']);

    $page->hover('#content h1');
    $page->script('document.activeElement.blur()');

    $page->wait(5.6);

    expect(visibleToasts($page))->toBe(['first error 3']);

    $page->click('li[data-tone="error"] button')
        ->assertDontSee('first error 3');
});

it('replaces the oldest message that hides by itself', function () {
    $page = visit(route('admin.test.toasts', ['tones' => 'error,success,success'], absolute: false));

    $page->assertSee('first success 3');

    expect(visibleToasts($page))->toBe(['first success 3', 'first success 2', 'first error 1']);

    $page->click('[data-send="info"]')
        ->assertSee('late1 info 1');

    expect(visibleToasts($page))->toBe(['late1 info 1', 'first success 3', 'first error 1']);
});

it('queues a message while three errors are visible', function () {
    $page = visit(route('admin.test.toasts', ['tones' => 'error,error,error'], absolute: false));

    $page->assertSee('first error 3')
        ->click('[data-send="success"]')
        ->wait(0.5)
        ->assertDontSee('late1 success 1');

    expect(visibleToasts($page))->toBe(['first error 3', 'first error 2', 'first error 1']);

    $page->click('li[data-tone="error"]:has-text("first error 3") button')
        ->assertSee('late1 success 1');

    expect(visibleToasts($page))->toBe(['late1 success 1', 'first error 2', 'first error 1']);
});
