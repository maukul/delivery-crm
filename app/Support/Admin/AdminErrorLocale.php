<?php

namespace App\Support\Admin;

use App\Http\Middleware\SetAdminLocale;
use Illuminate\Http\Request;

/**
 * The language of an admin error page.
 *
 * Errors such as an unknown address, an expired session or maintenance are
 * raised before the admin middleware sets the language, so this reads it
 * from the session when one is started, then from the language cookie, and
 * falls back to Ukrainian. During maintenance the page is always Ukrainian.
 */
final class AdminErrorLocale
{
    public const string FALLBACK = 'uk';

    public static function resolve(Request $request): string
    {
        if (app()->isDownForMaintenance()) {
            return self::FALLBACK;
        }

        $candidates = [
            $request->hasSession() ? $request->session()->get('locale') : null,
            $request->cookies->get(SetAdminLocale::COOKIE),
        ];

        foreach ($candidates as $locale) {
            if (in_array($locale, config('app.locales'), true)) {
                return $locale;
            }
        }

        return self::FALLBACK;
    }
}
