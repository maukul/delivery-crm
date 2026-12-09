<?php

use Symfony\Component\Yaml\Yaml;

/**
 * @return array<string, mixed>
 */
function testsWorkflow(): array
{
    $path = dirname(__DIR__, 3).'/.github/workflows/tests.yml';

    expect($path)->toBeFile();

    return Yaml::parseFile($path);
}

/**
 * @param  array<string, mixed>  $job
 */
function jobScript(array $job): string
{
    return collect($job['steps'] ?? [])
        ->map(fn (array $step): string => trim(($step['uses'] ?? '').' '.($step['run'] ?? '')))
        ->implode("\n");
}

it('runs on pull requests and pushes to main', function () {
    $on = testsWorkflow()['on'];

    expect($on)->toHaveKey('pull_request')
        ->and($on['push']['branches'] ?? [])->toContain('main');
});

it('has the required jobs', function () {
    expect(testsWorkflow()['jobs'])->toHaveKeys(['pint', 'larastan', 'frontend', 'tests', 'browser', 'sail-smoke']);
});

it('checks formatting, types and tests with the expected commands', function (string $job, string $command) {
    expect(jobScript(testsWorkflow()['jobs'][$job]))->toContain($command);
})->with([
    ['pint', 'vendor/bin/pint --test'],
    ['larastan', 'vendor/bin/phpstan analyse'],
    ['frontend', 'npm ci'],
    ['frontend', 'npx vue-tsc --noEmit'],
    ['frontend', 'npm run build'],
    ['frontend', 'npm test'],
    ['frontend', 'npm run storybook:build'],
    ['browser', 'npm run storybook:build'],
    ['browser', 'npm run build:testing'],
    ['browser', 'npx playwright install --with-deps chromium'],
    ['browser', 'php artisan test --testsuite=Browser'],
    ['tests', 'php artisan test --parallel --exclude-group=performance'],
    ['sail-smoke', 'curl -f'],
]);

it('uses php 8.4 for php jobs', function (string $job) {
    $setup = collect(testsWorkflow()['jobs'][$job]['steps'])
        ->first(fn (array $step): bool => str_starts_with($step['uses'] ?? '', 'shivammathur/setup-php'));

    expect($setup['with']['php-version'] ?? null)->toBe('8.4');
})->with(['pint', 'larastan', 'tests', 'browser']);

it('enables the sockets extension where composer installs the browser plugin', function (string $job) {
    $setup = collect(testsWorkflow()['jobs'][$job]['steps'])
        ->first(fn (array $step): bool => str_starts_with($step['uses'] ?? '', 'shivammathur/setup-php'));

    $extensions = array_map('trim', explode(',', $setup['with']['extensions'] ?? ''));

    expect($extensions)->toContain('sockets');
})->with(['pint', 'larastan', 'tests', 'browser', 'sail-smoke']);

it('runs tests against postgres 17 and redis 7', function () {
    $services = testsWorkflow()['jobs']['tests']['services'];

    expect($services['postgres']['image'])->toBe('postgres:17-bookworm')
        ->and($services['redis']['image'])->toStartWith('redis:7');

    // .env.example points at Sail hosts, so the job must override them.
    expect(testsWorkflow()['jobs']['tests']['env'] ?? [])
        ->toMatchArray(['DB_HOST' => '127.0.0.1', 'REDIS_HOST' => '127.0.0.1']);
});

it('runs the sail smoke check only when the environment changes', function () {
    $jobs = testsWorkflow()['jobs'];

    $filter = collect($jobs['changes']['steps'])
        ->first(fn (array $step): bool => str_starts_with($step['uses'] ?? '', 'dorny/paths-filter'));

    expect($filter['with']['filters'] ?? '')
        ->toContain('compose.yaml')
        ->toContain('composer.')
        ->toContain('docker/')
        ->and($jobs['sail-smoke']['needs'] ?? [])->toContain('changes')
        ->and($jobs['sail-smoke']['if'] ?? '')->toContain('needs.changes.outputs.environment');
});

it('runs frontend tests after the build they inspect', function () {
    $script = jobScript(testsWorkflow()['jobs']['frontend']);

    expect(strpos($script, 'npm test'))->toBeGreaterThan(strpos($script, 'npm run build'));
});

it('builds the testing assets before browser tests and keeps failure artifacts', function () {
    $job = testsWorkflow()['jobs']['browser'];
    $script = jobScript($job);

    expect(strpos($script, 'php artisan test --testsuite=Browser'))
        ->toBeGreaterThan(strpos($script, 'npm run build:testing'));

    $upload = collect($job['steps'])
        ->first(fn (array $step): bool => str_starts_with($step['uses'] ?? '', 'actions/upload-artifact'));

    expect($upload['if'] ?? null)->toBe('failure()')
        ->and($upload['with']['path'] ?? '')->toContain('tests/Browser/Screenshots');
});
