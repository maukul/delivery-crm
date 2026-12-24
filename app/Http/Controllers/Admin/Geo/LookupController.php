<?php

namespace App\Http\Controllers\Admin\Geo;

use App\Actions\Geo\CreateSettlementFromForm;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Geo\QuickSettlementRequest;
use App\Support\Geo\Lookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Suggestions and labels from the geography reference books for the choice
 * fields of forms. Any member of staff may read them, without a separate
 * permission; creating a settlement from a form needs its own one, checked
 * by the admin.can middleware of the route.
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

    /**
     * The label of a chosen value, marked when the record is in the trash.
     */
    public function show(string $kind, int $id): JsonResponse
    {
        $value = Lookup::show($kind, $id);

        abort_if($value === null, Response::HTTP_NOT_FOUND);

        return response()->json($value);
    }

    /**
     * Active settlements with exactly the postal code in `code`, optionally
     * in the country given by id in `country`.
     */
    public function postalCodes(Request $request): JsonResponse
    {
        $country = $request->filled('country') ? $request->integer('country') : null;

        return response()->json(Lookup::postalCodes((string) $request->string('code'), $country, $request->integer('page', 1)));
    }

    /**
     * The primary postal code of an active settlement, or null.
     */
    public function primaryPostalCode(int $settlement): JsonResponse
    {
        $code = Lookup::primaryPostalCode($settlement);

        abort_if($code === false, Response::HTTP_NOT_FOUND);

        return response()->json(['code' => $code]);
    }

    /**
     * Create a settlement without leaving the form it is chosen in. For a
     * duplicate the response offers the existing settlement.
     */
    public function storeSettlement(QuickSettlementRequest $request, CreateSettlementFromForm $create): JsonResponse
    {
        $settlement = $create->handle($request->settlement(), $request->postalCode());

        return response()->json(['id' => $settlement->id, 'label' => $settlement->label()], Response::HTTP_CREATED);
    }
}
