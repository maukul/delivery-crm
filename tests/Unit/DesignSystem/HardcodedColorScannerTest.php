<?php

use Tests\Support\DesignSystem\HardcodedColorScanner;

it('finds colours written directly', function (string $contents, string $match) {
    expect(HardcodedColorScanner::scan('example.vue', $contents))
        ->toBe([['file' => 'example.vue', 'line' => 1, 'match' => $match]]);
})->with([
    'arbitrary hex value' => ['<div class="bg-[#ff0000]">', '#ff0000'],
    'hex in a declaration' => ['color: #123456;', '#123456'],
    'palette utility' => ['<div class="p-2 bg-red-500">', 'bg-red-500'],
    'palette utility with a variant' => ['<a class="hover:text-white">', 'text-white'],
    'named colour in a style' => ['<p style="color: red">', 'red'],
    'colour function' => ['background: rgb(0 0 0);', 'rgb(0 0 0)'],
    'arbitrary colour function' => ['<div class="bg-[rgb(0,0,0)]">', 'rgb(0,0,0)'],
    'second colour of a shadow' => ['box-shadow: 0 1px 2px var(--x), 0 2px 4px #1a2027;', '#1a2027'],
]);

it('finds every colour of a multi-colour value', function () {
    $findings = HardcodedColorScanner::scan('app.css', 'a { box-shadow: 0 2px 4px #1a202714, 0 6px 16px #1a20271f; border: 1px solid navy; }');

    expect(array_column($findings, 'match'))->toBe(['#1a202714', '#1a20271f', 'navy']);
});

it('reports the line of each finding', function () {
    $contents = "<template>\n  <div class=\"p-2\">\n    <span class=\"text-white\">\n</template>\n<style>\na { color: #123456; }\n</style>";

    expect(HardcodedColorScanner::scan('resources/js/pages/Example.vue', $contents))->toBe([
        ['file' => 'resources/js/pages/Example.vue', 'line' => 3, 'match' => 'text-white'],
        ['file' => 'resources/js/pages/Example.vue', 'line' => 6, 'match' => '#123456'],
    ]);
});

it('ignores things that only look like colours', function (string $contents) {
    expect(HardcodedColorScanner::scan('example.vue', $contents))->toBe([]);
})->with([
    'fragment link' => ['<a href="#top">Top</a>'],
    'character reference' => ['a &#8212; b &#x2014; c'],
    'vue slot' => ['<template #default>'],
    'function named like a colour' => ['const value = getColor(name);'],
    'svg reference' => ['fill: url(#grad);'],
    'hash in text' => ['<p>Press #add to continue</p>'],
    'current colour' => ['color: currentColor;'],
    'transparent and inherit' => ['background: transparent; border-color: inherit;'],
    'colour in a comment' => ['/* color: #123456; */ <!-- bg-red-500 -->'],
    'token utilities' => ['<div class="bg-surface text-text-muted border-border-field shadow-2">'],
    'status tone utilities' => ['<span class="bg-status-tone-red-bg text-status-tone-red-fg">'],
    'token variable' => ['border: 1px solid var(--color-status-tone-red-bg);'],
]);
