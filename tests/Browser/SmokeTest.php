<?php

use Tests\Support\Browser\BrowserAssertions;

it('renders the admin home page from the testing build', function () {
    $page = visit('/admin');

    $page->assertSee(__('admin.home.title', locale: 'uk'));

    BrowserAssertions::assertConsoleClean($page);
});

it('renders pages that exist only in the testing build', function () {
    $page = visit(route('admin.test.probe', absolute: false));

    $page->assertSee('Probe page');

    BrowserAssertions::assertConsoleClean($page);
});
