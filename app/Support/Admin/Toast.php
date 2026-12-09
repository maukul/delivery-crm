<?php

namespace App\Support\Admin;

use Inertia\Inertia;

/**
 * One-time messages about the result of an action, shown as toasts on the next page.
 *
 * Messages of one request add up, so an action may report several results.
 */
final class Toast
{
    public const string SUCCESS = 'success';

    public const string INFO = 'info';

    public const string WARNING = 'warning';

    public const string ERROR = 'error';

    /**
     * @param  self::SUCCESS|self::INFO|self::WARNING|self::ERROR  $tone
     */
    public static function push(string $tone, string $message): void
    {
        $toasts = Inertia::getFlashed()['toasts'] ?? [];

        Inertia::flash('toasts', [...$toasts, ['tone' => $tone, 'message' => $message]]);
    }
}
