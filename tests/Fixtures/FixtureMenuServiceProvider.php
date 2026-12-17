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
     * The product menu keeps its own icons, so none of them may appear here.
     *
     * @var list<string>
     */
    private const array LONG_MENU_ICONS = [
        'info', 'list-filter', 'box', 'circle-dashed', 'warehouse', 'users', 'user', 'building',
        'navigation', 'briefcase', 'calculator', 'receipt', 'wallet', 'credit-card', 'banknote', 'ellipsis',
        'percent', 'file-text', 'files', 'folder', 'clipboard-list', 'calendar', 'clock', 'mail',
        'phone', 'map-pin', 'route', 'plane', 'ship', 'train-front', 'bike', 'car',
        'scale', 'ruler', 'tag', 'tags', 'barcode', 'qr-code', 'printer', 'settings',
    ];

    /**
     * @var array<string, array<string, string>>
     */
    private const array TEXTS = [
        'uk' => [
            'fields_demo.groups.choices' => 'Вибір',
            'fields_demo.fields.description' => 'Опис',
            'fields_demo.fields.weight' => 'Вага',
            'fields_demo.fields.kind' => 'Тип',
            'fields_demo.fields.fragile' => 'Крихкий вантаж',
            'fields_demo.fields.delivery' => 'Доставка',
            'fields_demo.fields.insured' => 'Страхування',
            'fields_demo.options.letter' => 'Лист',
            'fields_demo.options.parcel' => 'Посилка',
            'fields_demo.options.door' => 'До дверей',
            'fields_demo.options.depot' => 'До депо',
            'fields_demo.title' => 'Усі поля',
            'fields_demo.groups.texts' => 'Тексти',
            'fields_demo.fields.title' => 'Назва',
            'fields_demo.fields.note' => 'Примітка',
            'countries.create' => 'Новий тестовий запис',
            'countries.groups.main' => 'Основне',
            'countries.fields.name' => 'Назва',
            'countries.fields.code' => 'Код',
            'countries.fields.area' => 'Площа',
            'countries.columns.name' => 'Назва',
            'countries.columns.code' => 'Код',
            'countries.columns.area' => 'Площа, км²',
            'countries.filters.code' => 'Код',
            'countries.filters.has_area' => 'Площа',
            'countries.filters.has_area_yes' => 'Вказана',
            'countries.filters.has_area_no' => 'Не вказана',
            'countries.empty' => 'Тестових записів ще немає.',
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
            'fields_demo.groups.choices' => 'Выбор',
            'fields_demo.fields.description' => 'Описание',
            'fields_demo.fields.weight' => 'Вес',
            'fields_demo.fields.kind' => 'Тип',
            'fields_demo.fields.fragile' => 'Хрупкий груз',
            'fields_demo.fields.delivery' => 'Доставка',
            'fields_demo.fields.insured' => 'Страхование',
            'fields_demo.options.letter' => 'Письмо',
            'fields_demo.options.parcel' => 'Посылка',
            'fields_demo.options.door' => 'До двери',
            'fields_demo.options.depot' => 'До депо',
            'fields_demo.title' => 'Все поля',
            'fields_demo.groups.texts' => 'Тексты',
            'fields_demo.fields.title' => 'Название',
            'fields_demo.fields.note' => 'Примечание',
            'countries.create' => 'Новая тестовая запись',
            'countries.groups.main' => 'Основное',
            'countries.fields.name' => 'Название',
            'countries.fields.code' => 'Код',
            'countries.fields.area' => 'Площадь',
            'countries.columns.name' => 'Название',
            'countries.columns.code' => 'Код',
            'countries.columns.area' => 'Площадь, км²',
            'countries.filters.code' => 'Код',
            'countries.filters.has_area' => 'Площадь',
            'countries.filters.has_area_yes' => 'Указана',
            'countries.filters.has_area_no' => 'Не указана',
            'countries.empty' => 'Тестовых записей ещё нет.',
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
            'fields_demo.groups.choices' => 'Choices',
            'fields_demo.fields.description' => 'Description',
            'fields_demo.fields.weight' => 'Weight',
            'fields_demo.fields.kind' => 'Kind',
            'fields_demo.fields.fragile' => 'Fragile',
            'fields_demo.fields.delivery' => 'Delivery',
            'fields_demo.fields.insured' => 'Insurance',
            'fields_demo.options.letter' => 'Letter',
            'fields_demo.options.parcel' => 'Parcel',
            'fields_demo.options.door' => 'To the door',
            'fields_demo.options.depot' => 'To the depot',
            'fields_demo.title' => 'All fields',
            'fields_demo.groups.texts' => 'Texts',
            'fields_demo.fields.title' => 'Title',
            'fields_demo.fields.note' => 'Note',
            'countries.create' => 'New test record',
            'countries.groups.main' => 'Main',
            'countries.fields.name' => 'Name',
            'countries.fields.code' => 'Code',
            'countries.fields.area' => 'Area',
            'countries.columns.name' => 'Name',
            'countries.columns.code' => 'Code',
            'countries.columns.area' => 'Area, km²',
            'countries.filters.code' => 'Code',
            'countries.filters.has_area' => 'Area',
            'countries.filters.has_area_yes' => 'Given',
            'countries.filters.has_area_no' => 'Not given',
            'countries.empty' => 'There are no test records yet.',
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
                ->item('countries', 'fixtures.menu.countries', 'landmark', 'admin.countries.index', 'countries.view')
                ->item('regions', 'fixtures.menu.regions', 'compass', 'admin.regions.index', 'regions.view')
                ->group('places', 'fixtures.menu.places', 'map-pinned', fn (MenuGroupBuilder $group) => $group
                    ->item('cities', 'fixtures.menu.cities', 'flag', 'admin.test.cities')
                    ->item('streets', 'fixtures.menu.streets', 'milestone', 'admin.test.streets'));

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
