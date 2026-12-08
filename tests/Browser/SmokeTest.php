<?php

use Tests\Support\Browser\BrowserAssertions;

it('renders the admin home page from the testing build', function () {
    $page = visit('/admin');

    $page->assertSee(__('admin.home.title', locale: 'uk'));

    BrowserAssertions::assertConsoleClean($page);
});
