<?php

namespace Tests\Fixtures\Http;

use App\Models\DeliveryType;
use App\Rules\SelectableRecord;
use Illuminate\Foundation\Http\FormRequest;
use Tests\Fixtures\Models\Shipment;

/**
 * Saves the delivery type of a fixture shipment the way forms of other
 * sections will: the type already saved stays valid.
 */
class ShipmentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $shipment = $this->route('shipment');
        $current = $shipment instanceof Shipment ? $shipment->delivery_type_id : null;

        return [
            'delivery_type_id' => ['bail', 'required', 'integer', new SelectableRecord(DeliveryType::class, current: $current)],
        ];
    }
}
