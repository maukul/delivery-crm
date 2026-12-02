<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the admin area reachable only in local and testing environments
 * until staff sign-in exists.
 */
class EnsureAdminAvailable
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(app()->environment(['local', 'testing']), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
