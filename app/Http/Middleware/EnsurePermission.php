<?php

namespace App\Http\Middleware;

use App\Support\Admin\PermissionChecker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the request through only when the staff member holds the permission
 * named in the route, as in `admin.can:geo.countries.view`. It asks the
 * same PermissionChecker as the menu and page actions, so the real roles
 * replace the binding without touching the routes.
 */
class EnsurePermission
{
    public function __construct(private readonly PermissionChecker $can) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        abort_unless($this->can->allows($permission), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
