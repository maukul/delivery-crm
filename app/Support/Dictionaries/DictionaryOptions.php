<?php

namespace App\Support\Dictionaries;

use App\Enums\ServiceScope;
use App\Models\CargoType;
use App\Models\Contracts\Selectable;
use App\Models\Currency;
use App\Models\DeliveryType;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Choices from the delivery dictionaries for the forms of other sections.
 *
 * Only records that may be chosen are offered, in the default order of
 * each dictionary, labelled in the interface language. Access is not
 * checked here: anyone who reaches the admin may get the choices.
 */
final class DictionaryOptions
{
    /**
     * Services, optionally narrowed by scope and by showing in the widget.
     *
     * @return list<array{value: int, label: string, code: string, scope: string, currencyCode: string, volumetricFactor: float}>
     */
    public static function services(?ServiceScope $scope = null, ?bool $widget = null): array
    {
        return Service::selectableQuery()
            ->when($scope !== null, fn (Builder $query) => $query->where('scope', $scope))
            ->when($widget !== null, fn (Builder $query) => $query->where('show_in_widget', $widget))
            ->with('currency')
            ->ordered()
            ->get()
            ->map(fn (Service $service): array => [
                'value' => $service->id,
                'label' => $service->optionLabel(),
                'code' => $service->code,
                'scope' => $service->scope->value,
                'currencyCode' => $service->currency->code,
                'volumetricFactor' => (float) $service->volumetric_factor,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    public static function deliveryTypes(): array
    {
        return self::options(DeliveryType::selectableQuery()->ordered());
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    public static function cargoTypes(): array
    {
        return self::options(CargoType::selectableQuery()->ordered());
    }

    /**
     * Active currencies.
     *
     * @return list<array{value: int, label: string}>
     */
    public static function currencies(): array
    {
        return self::options(Currency::selectableQuery()->ordered());
    }

    /**
     * Every currency outside the trash, the inactive ones too, labelled by
     * code: services may still use them, so the list of services filters by them.
     *
     * @return list<array{value: int, label: string}>
     */
    public static function currencyFilter(): array
    {
        return Currency::query()->ordered()->get()
            ->map(fn (Currency $currency): array => ['value' => $currency->id, 'label' => $currency->code])
            ->values()
            ->all();
    }

    /**
     * @param  Builder<covariant Model>  $query  ordered records that may be chosen
     * @return list<array{value: int, label: string}>
     */
    private static function options(Builder $query): array
    {
        return $query->get()
            ->map(function (Model $record): array {
                /** @var Model&Selectable $record */
                return ['value' => (int) $record->getKey(), 'label' => $record->optionLabel()];
            })
            ->values()
            ->all();
    }
}
