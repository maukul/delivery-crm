<?php

namespace App\Support\Admin;

use Carbon\Carbon;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows admin errors as the admin error page, in the staff member's language.
 *
 * Other areas, validation redirects, JSON responses and, while debugging,
 * server errors keep the framework's own response.
 */
final class AdminErrorPage
{
    public function __invoke(ExceptionResponse $error): ExceptionResponse|Response
    {
        $status = $error->statusCode();
        $request = $error->request;

        if ($status < 400 || ! $request->is('admin', 'admin/*') || ($request->expectsJson() && ! $request->header('X-Inertia'))) {
            return $error->response;
        }

        if ($status >= 500 && config('app.debug')) {
            return $error->response;
        }

        $locale = AdminErrorLocale::resolve($request);

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        // Shared data reads the session and the menu, which an error page must not depend on.
        Inertia::flushShared();

        return $error->render('Admin/Error', [
            'status' => $status,
            'group' => $status >= 500 ? 'server' : 'client',
            'homeUrl' => route('admin.home', absolute: false),
            'locale' => $locale,
            'app' => [
                'name' => config('app.name'),
                'version' => config('app.version'),
            ],
        ]);
    }
}
