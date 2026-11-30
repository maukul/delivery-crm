<?php

use Illuminate\Queue\CallQueuedClosure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

it('stores cache entries in redis', function () {
    $key = 'env-test:'.Str::uuid();

    Cache::store('redis')->put($key, 'value', 60);

    expect(Cache::store('redis')->get($key))->toBe('value');

    Cache::store('redis')->forget($key);
});

it('pushes jobs to a redis queue', function () {
    $queue = 'env-test-'.Str::uuid();

    Queue::connection('redis')->pushOn($queue, CallQueuedClosure::create(function () {}));

    expect(Redis::llen("queues:{$queue}"))->toBe(1);

    Redis::del("queues:{$queue}");
});

it('defaults queue, cache and session to redis', function (string $variable, string $configFile) {
    $example = (string) file_get_contents(base_path('.env.example'));
    $config = (string) file_get_contents(config_path($configFile));

    expect($example)->toMatch("/^{$variable}=redis$/m")
        ->and($config)->toContain("env('{$variable}', 'redis')");
})->with([
    ['QUEUE_CONNECTION', 'queue.php'],
    ['CACHE_STORE', 'cache.php'],
    ['SESSION_DRIVER', 'session.php'],
]);
