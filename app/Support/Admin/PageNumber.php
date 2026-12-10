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
     * The address to redirect to when the requested page number is out of
     * range, or null when it can be shown as it is.
     *
     * A number that is not a positive integer leads to the same address
     * without it (the first page); a number past the last page leads to the
     * last page.
     *
     * @param  LengthAwarePaginator<array-key, mixed>  $paginator
     */
    public static function normalize(Request $request, LengthAwarePaginator $paginator): ?string
    {
        $name = $paginator->getPageName();

        if (! $request->query->has($name)) {
            return null;
        }

        $number = filter_var($request->query($name), FILTER_VALIDATE_INT);

        if ($number === false || $number < 1) {
            return $request->fullUrlWithoutQuery([$name]);
        }

        if ($number > $paginator->lastPage()) {
            return $request->fullUrlWithQuery([$name => $paginator->lastPage()]);
        }

        return null;
    }
}
