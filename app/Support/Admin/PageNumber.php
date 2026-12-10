<?php

namespace App\Support\Admin;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Keeps the page number in the address equal to the page that is shown.
 */
final class PageNumber
{
    /**
     * The address to redirect to when the page number in the address is not
     * the one shown, or null when it can be shown as it is.
     *
     * The first page has no number in its address. A number that is not a
     * positive integer leads to the first page, a number past the last page
     * to the last page, and a number with a plus sign to its plain form.
     *
     * @param  LengthAwarePaginator<array-key, mixed>  $paginator
     */
    public static function normalize(Request $request, LengthAwarePaginator $paginator): ?string
    {
        $name = $paginator->getPageName();

        if (! $request->query->has($name)) {
            return null;
        }

        $requested = $request->query($name);
        $number = filter_var($requested, FILTER_VALIDATE_INT);
        $shown = $number === false || $number < 1 ? 1 : min($number, $paginator->lastPage());

        if ($shown === 1) {
            return $request->fullUrlWithoutQuery([$name]);
        }

        if ($requested !== (string) $shown) {
            return $request->fullUrlWithQuery([$name => $shown]);
        }

        return null;
    }
}
