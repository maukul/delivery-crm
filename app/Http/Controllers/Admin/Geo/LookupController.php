<?php

namespace App\Http\Controllers\Admin\Geo;

use App\Http\Controllers\Controller;
use App\Support\Geo\Lookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Suggestions and labels from the geography reference books for the choice
 * fields of forms. Any member of staff may read them, without a separate
 * permission.
 */
class LookupController extends Controller
{
    /**
     * Parents a lookup may be narrowed by, as query parameters.
     */
    private const CONSTRAINTS = ['country', 'region', 'district', 'settlement'];

    /**
     * A page of suggestions for the term in `q`.
     */
    public function search(Request $request, string $kind): JsonResponse
    {
        $constraints = [];

        foreach (self::CONSTRAINTS as $parent) {
            if ($request->filled($parent)) {
                $constraints[$parent] = $request->integer($parent);
            }
        }

        return response()->json(Lookup::search($kind, (string) $request->string('q'), $constraints, $request->integer('page', 1)));
    }
}
