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
    'hex after an image' => ['background: url("x.png") #ffffff;', '#ffffff'],
    'named colour in a vue style binding' => ['<div :style="{ color: \'red\' }">', 'red'],
    'named colour in a camel case style key' => ["const style = { backgroundColor: 'navy' };", 'navy'],
    'named colour assigned to a style' => ["el.style.color = 'red';", 'red'],
    'named colour in an svg attribute' => ['<path fill="white" />', 'white'],
    'named colour in an svg stroke' => ["<circle stroke='black' />", 'black'],
    'side border utility' => ['<td class="border-b-gray-200">', 'border-b-gray-200'],
    'ring offset utility' => ['<button class="ring-offset-white">', 'ring-offset-white'],
    'placeholder utility' => ['<input class="placeholder-slate-400">', 'placeholder-slate-400'],
]);

it('finds every colour of a multi-colour value', function () {
    $findings = HardcodedColorScanner::scan('app.css', 'a { box-shadow: 0 2px 4px #1a202714, 0 6px 16px #1a20271f; border: 1px solid navy; }');

    expect(array_column($findings, 'match'))->toBe(['#1a202714', '#1a20271f', 'navy']);
});

it('finds every colour of a value written across lines', function () {
    $findings = HardcodedColorScanner::scan('app.css', "a {\n  box-shadow:\n    0 1px 2px #1a2027,\n    0 2px 4px #000000;\n}");

    expect($findings)->toBe([
        ['file' => 'app.css', 'line' => 3, 'match' => '#1a2027'],
        ['file' => 'app.css', 'line' => 4, 'match' => '#000000'],
    ]);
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
    'method named like a colour function' => ['const value = theme.color(name);'],
    'bound svg attribute' => ['<path :fill="tone" />'],
    'colour word in a key that is not a style' => ["const filters = { status: 'red' };"],
    'colour word in text after a style' => ['<p style="color: var(--color-text)">Red apples; white pears</p>'],
    'image url' => ['background: url("images/red.png");'],
]);

it('ignores colour words outside a style position', function (string $file, string $contents) {
    expect(HardcodedColorScanner::scan($file, $contents))->toBe([]);
})->with([
    'property of another object' => ['example.ts', "params.color = 'red';"],
    'prop type' => ['Example.vue', "<script setup lang=\"ts\">\ndefineProps<{ color: 'red' | 'blue' }>();\n</script>"],
    'variable named like a property' => ['example.ts', "const fill = 'white';"],
    'style value ending with a comma' => ['example.ts', "const style = { color: tone,\n    label: gold };"],
    'style value ending with a comma in a binding' => ['Example.vue', "<template>\n<div :style=\"{ color: tone,\n label: gold }\" />\n</template>"],
    'private method after a colon' => ['example.ts', "static isQueue(value: object): boolean {\n    return ready ? false : #add in value;\n}"],
    'private method in a script block' => ['Example.vue', "<script setup lang=\"ts\">\nconst ok = ready ? false : #add in queue;\n</script>"],
    'colour in a script comment' => ['example.ts', "// border: 1px solid #ffffff\nconst a = 1;"],
]);

it('finds colours anywhere in a style value', function (string $file, string $contents, string $match) {
    expect(HardcodedColorScanner::scan($file, $contents))
        ->toBe([['file' => $file, 'line' => 1, 'match' => $match]]);
})->with([
    'hex after a width' => ['example.ts', "const style = { border: '1px solid #ffffff' };", '#ffffff'],
    'named colour after a width' => ['example.ts', "el.style.border = '1px solid red';", 'red'],
    'quoted kebab case key' => ['example.ts', "const style = { 'background-color': 'red' };", 'red'],
    'kebab case key in a binding' => ['Example.vue', "<div :style=\"{ 'border-color': 'navy' }\" />", 'navy'],
    'box shadow' => ['app.css', 'a { box-shadow: 0 1px 2px black; }', 'black'],
    'caret colour' => ['app.css', 'input { caret-color: red; }', 'red'],
    'accent colour' => ['app.css', 'input { accent-color: green; }', 'green'],
    'text decoration colour' => ['app.css', 'a { text-decoration-color: blue; }', 'blue'],
    'stop colour' => ['Example.vue', '<stop style="stop-color: white" />', 'white'],
    'custom property' => ['app.css', ':root { --x: red; }', 'red'],
    'caret colour key' => ['example.ts', "const style = { caretColor: 'red' };", 'red'],
    'accent colour key' => ['example.ts', "const style = { accentColor: 'red' };", 'red'],
    'text decoration colour key' => ['example.ts', "const style = { textDecorationColor: 'red' };", 'red'],
    'custom property set from a script' => ['example.ts', "el.style.setProperty('--x', 'red');", 'red'],
    'hex in a script string' => ['example.ts', "const accent = '#1a2027';", '#1a2027'],
    'colour function in a script string' => ['example.ts', 'const accent = `rgb(0 0 0)`;', 'rgb(0 0 0)'],
]);
