<?php

namespace App\Exceptions\Geo;

use App\Models\Geo\Settlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * An active settlement of the same place already exists.
 *
 * Forms get an ordinary validation error of the name. A JSON response also
 * carries the existing settlement in `duplicate`, so it can be chosen instead.
 */
final class DuplicateSettlement extends ValidationException
{
    private ?Settlement $settlement = null;

    public static function of(Settlement $settlement): self
    {
        $exception = self::withMessages([
            'name.uk' => __('geo.settlement.duplicate', ['name' => $settlement->label()]),
        ]);
        $exception->settlement = $settlement;

        return $exception;
    }

    /**
     * The JSON response, or false to leave the request to the default handling.
     */
    public function render(Request $request): JsonResponse|false
    {
        if ($this->settlement === null || ! $request->expectsJson()) {
            return false;
        }

        return response()->json([
            'message' => $this->getMessage(),
            'errors' => $this->errors(),
            'duplicate' => ['id' => $this->settlement->id, 'label' => $this->settlement->label()],
        ], $this->status);
    }
}
