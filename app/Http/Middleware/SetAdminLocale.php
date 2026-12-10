<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the interface language chosen for the session, falling back to
 * Ukrainian for anything that is not a supported locale.
 *
 * A copy of the language goes to a plain cookie, so error pages shown before
 * the session starts speak the same language.
 */
class SetAdminLocale
{
    public const string COOKIE = 'admin_locale';

    /**
     * How long the language cookie lives, in minutes: a year.
     */
    private const int COOKIE_MINUTES = 60 * 24 * 365;

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale');

        if (! in_array($locale, config('app.locales'), true)) {
            $locale = 'uk';
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        if ($request->cookie(self::COOKIE) !== $locale) {
            self::rememberInCookie($locale);
        }

        return $next($request);
    }

    /**
     * Queue the language cookie for the response.
     */
    public static function rememberInCookie(string $locale): void
    {
        Cookie::queue(Cookie::make(self::COOKIE, $locale, self::COOKIE_MINUTES, httpOnly: true, sameSite: 'lax'));
    }
}
