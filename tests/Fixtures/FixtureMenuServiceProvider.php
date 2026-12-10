<?php

namespace Tests\Fixtures;

use App\Support\Admin\Menu\MenuGroupBuilder;
use App\Support\Admin\Menu\MenuRegistry;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\ServiceProvider;

/**
 * Menu entries of the fixture pages, with their texts in every interface language.
 *
 * With `fixtures.long_menu` set, a section of forty more items fills the menu
 * beyond the height of the window.
 */
class FixtureMenuServiceProvider extends ServiceProvider
{
    public const int LONG_MENU_SIZE = 40;

    /**
     * Icons left over after the product and fixture entries, one per long menu item.
     *
     * @var list<string>
     */
    private const array LONG_MENU_ICONS = [
        'package', 'truck', 'box', 'boxes', 'warehouse', 'users', 'user', 'building',
        'building-2', 'briefcase', 'calculator', 'receipt', 'wallet', 'credit-card', 'banknote', 'coins',
        'percent', 'file-text', 'files', 'folder', 'clipboard-list', 'calendar', 'clock', 'mail',
        'phone', 'map-pin', 'route', 'plane', 'ship', 'train-front', 'bike', 'car',
        'scale', 'ruler', 'tag', 'tags', 'barcode', 'qr-code', 'printer', 'settings',
    ];

    /**
     * @var array<string, array<string, string>>
     */
    private const array TEXTS = [
        'uk' => [
            'menu.sections.dictionaries' => 'Довідники',
            'menu.sections.long' => 'Довге меню',
            'menu.countries' => 'Тестові записи',
            'menu.regions' => 'Регіони',
            'menu.places' => 'Місця',
            'menu.cities' => 'Міста',
            'menu.streets' => 'Вулиці',
            'menu.long' => 'Пункт',
        ],
        'ru' => [
            'menu.sections.dictionaries' => 'Справочники',
            'menu.sections.long' => 'Длинное меню',
            'menu.countries' => 'Тестовые записи',
            'menu.regions' => 'Регионы',
            'menu.places' => 'Места',
            'menu.cities' => 'Города',
            'menu.streets' => 'Улицы',
            'menu.long' => 'Пункт',
        ],
        'en' => [
            'menu.sections.dictionaries' => 'Dictionaries',
            'menu.sections.long' => 'Long menu',
            'menu.countries' => 'Test records',
            'menu.regions' => 'Regions',
            'menu.places' => 'Places',
            'menu.cities' => 'Cities',
            'menu.streets' => 'Streets',
            'menu.long' => 'Item',
        ],
    ];

    public function boot(): void
    {
        $this->addTexts();

        $this->app->extend(MenuRegistry::class, function (MenuRegistry $menu): MenuRegistry {
            $menu->section('dictionaries', 'fixtures.menu.sections.dictionaries')
                ->item('countries', 'fixtures.menu.countries', 'globe', 'admin.countries.index', 'countries.view')
                ->item('regions', 'fixtures.menu.regions', 'map', 'admin.regions.index', 'regions.view')
                ->group('places', 'fixtures.menu.places', 'list-checks', fn (MenuGroupBuilder $group) => $group
                    ->item('cities', 'fixtures.menu.cities', 'flag', 'admin.test.cities')
                    ->item('streets', 'fixtures.menu.streets', 'signpost', 'admin.test.streets'));

            if (config('fixtures.long_menu')) {
                $section = $menu->section('long', 'fixtures.menu.sections.long');

                foreach (range(1, self::LONG_MENU_SIZE) as $number) {
                    $section->item("long-{$number}", "fixtures.menu.long_{$number}", self::LONG_MENU_ICONS[$number - 1], "admin.test.long-menu.{$number}");
                }
            }

            return $menu;
        });
    }

    private function addTexts(): void
    {
        foreach (self::TEXTS as $locale => $lines) {
            foreach (range(1, self::LONG_MENU_SIZE) as $number) {
                $lines["menu.long_{$number}"] = "{$lines['menu.long']} {$number}";
            }

            Lang::addLines(array_combine(
                array_map(fn (string $key) => "fixtures.{$key}", array_keys($lines)),
                $lines,
            ), $locale);
        }
    }
}
