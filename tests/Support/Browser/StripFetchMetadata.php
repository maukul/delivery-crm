<?php

namespace Tests\Support\Browser;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drop the fetch metadata headers, so requests look like they come from a
 * browser or proxy that does not send them and the CSRF token is checked.
 */
final class StripFetchMetadata
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        foreach (['Sec-Fetch-Site', 'Sec-Fetch-Mode', 'Sec-Fetch-Dest', 'Sec-Fetch-User'] as $header) {
            $request->headers->remove($header);
        }

        return $next($request);
    }
}
