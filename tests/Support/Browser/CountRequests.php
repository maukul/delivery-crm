<?php

namespace Tests\Support\Browser;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Count the requests that change data, keyed by method and path, in the
 * array cache shared by the test and the server it runs in the same process.
 */
final class CountRequests
{
    private const string PREFIX = 'browser-tests.requests.';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            Cache::store('array')->increment(self::key($request->method(), $request->path()));
        }

        return $next($request);
    }

    public static function count(string $method, string $path): int
    {
        return (int) Cache::store('array')->get(self::key($method, $path), 0);
    }

    private static function key(string $method, string $path): string
    {
        return self::PREFIX.strtoupper($method).' /'.trim($path, '/');
    }
}
