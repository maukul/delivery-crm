<?php

namespace Tests\Support\Browser;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;

/**
 * Walks a dictionary through its pages the way an admin does: creates a
 * record, finds it, edits it, moves it to the trash and restores it.
 */
final class DictionaryWalk
{
    public const string ROWS = '#content tbody tr[data-row-id]';

    public const string SAVE = '#content [data-action="save"]';

    public const string DIALOG = '[role="alertdialog"]';

    /**
     * @param  string  $resource  the path segment of the dictionary, such as `services`
     * @param  class-string<Model>  $model
     * @param  Closure(AwaitableWebpage|PendingAwaitablePage): void  $fillForm  fills the create form with a record named `$name`
     * @param  string  $search  a part of `$name` that the other records of the list do not have
     * @param  bool  $hasCode  whether the record has a code that the edit form shows read-only
     */
    public static function walk(
        string $resource,
        string $model,
        string $name,
        Closure $fillForm,
        string $search,
        string $renamed,
        bool $hasCode = true,
    ): void {
        $list = "/admin/{$resource}";

        $page = visit($list);

        $page->click('#content a[data-action="create"]');
        self::waitForPath($page, "{$list}/create");
        $fillForm($page);
        $page->click(self::SAVE);
        self::waitForPath($page, $list);
        $page->assertSee("Запис «{$name}» збережено.");

        $record = $model::query()->latest('id')->firstOrFail();
        expect($record->name->get())->toBe($name);

        $page->fill('[data-search-field]', $search);
        BrowserAssertions::waitUntil($page, "document.querySelectorAll('".self::ROWS."').length === 1");
        $page->assertSeeIn(self::ROWS, $name)
            ->assertQueryStringHas('search', $search);

        $page->click(self::rowAction($record, 'edit'));
        self::waitForPath($page, "{$list}/{$record->getKey()}/edit");
        $page->assertSeeIn('#content h1', $name);

        if ($hasCode) {
            $page->assertAttribute('#field-code', 'readonly', '')
                ->assertSee('Код не змінюється після створення.');
        }

        $page->fill('#field-name-uk', $renamed)
            ->click(self::SAVE);
        self::waitForPath($page, $list);
        $page->assertSee("Запис «{$renamed}» збережено.");

        expect($record->fresh()->name->get())->toBe($renamed);

        $page->click(self::rowAction($record, 'delete'))
            ->assertSeeIn(self::DIALOG, $renamed)
            ->click('[data-dialog-confirm]');
        BrowserAssertions::waitUntil($page, "document.querySelector('".self::rowAction($record, 'delete')."') === null");
        $page->assertSee('переміщено в кошик');

        expect($record->fresh()->trashed())->toBeTrue();

        $page->navigate("{$list}/trash");
        $page->click(self::rowAction($record, 'restore'))
            ->click('[data-dialog-confirm]');
        BrowserAssertions::waitUntil($page, "document.querySelector('".self::rowAction($record, 'restore')."') === null");
        $page->assertSee('відновлено');

        expect($record->fresh()->trashed())->toBeFalse();

        $page->navigate($list)
            ->assertSeeIn(self::ROWS.'[data-row-id="'.$record->getKey().'"]', $renamed);

        BrowserAssertions::assertConsoleClean($page);
    }

    public static function rowAction(Model $record, string $action): string
    {
        return self::ROWS."[data-row-id=\"{$record->getKey()}\"] [data-action=\"{$action}\"]";
    }

    public static function waitForPath(AwaitableWebpage|PendingAwaitablePage $page, string $path): void
    {
        BrowserAssertions::waitUntil($page, "window.location.pathname === '{$path}'");
    }
}
