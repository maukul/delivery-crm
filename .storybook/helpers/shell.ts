import { onBeforeUnmount, watchEffect } from 'vue';
import type { Locale, MenuItem, MenuSection } from '../../resources/js/types';
import { page } from '../mocks/inertia';

type Texts = {
    main: string;
    home: string;
    dictionaries: string;
    rates: string;
    places: string;
    cities: string;
    streets: string;
    depots: string;
    product: string;
};

/**
 * The longest names the menu and the top bar may meet, per interface language.
 */
const longTexts: Record<Locale, Texts> = {
    uk: {
        main: 'Основне',
        home: 'Головна',
        dictionaries: 'Довідники доставки й митного оформлення',
        rates: 'Тарифи міжнародної доставки й митного оформлення',
        places: 'Населені пункти та адреси доставки',
        cities: 'Міста й селища міського типу',
        streets: 'Вулиці, провулки й площі',
        depots: 'Депо',
        product: 'Delivery CRM — центральний склад і всі регіональні депо компанії',
    },
    ru: {
        main: 'Основное',
        home: 'Главная',
        dictionaries: 'Справочники доставки и таможенного оформления',
        rates: 'Тарифы международной доставки и таможенного оформления',
        places: 'Населённые пункты и адреса доставки',
        cities: 'Города и посёлки городского типа',
        streets: 'Улицы, переулки и площади',
        depots: 'Депо',
        product: 'Delivery CRM — центральный склад и все региональные депо компании',
    },
    en: {
        main: 'Main',
        home: 'Home',
        dictionaries: 'Delivery and customs clearance dictionaries',
        rates: 'International delivery and customs clearance rates',
        places: 'Settlements and delivery addresses',
        cities: 'Cities and urban-type settlements',
        streets: 'Streets, lanes and squares',
        depots: 'Depots',
        product: 'Delivery CRM — central warehouse and every regional depot of the company',
    },
};

function item(key: string, label: string, icon: MenuItem['icon'], active = false): MenuItem {
    return { type: 'item', key, label, icon, url: `/admin/${key}`, active };
}

function longMenu(texts: Texts): MenuSection[] {
    return [
        { key: 'main', label: texts.main, entries: [{ ...item('home', texts.home, 'house'), url: '/admin' }] },
        {
            key: 'dictionaries',
            label: texts.dictionaries,
            entries: [
                item('rates', texts.rates, 'globe'),
                {
                    type: 'group',
                    key: 'places',
                    label: texts.places,
                    icon: 'list-checks',
                    active: true,
                    expanded: true,
                    items: [item('cities', texts.cities, 'flag', true), item('streets', texts.streets, 'signpost')],
                },
                item('warehouses', texts.depots, 'warehouse'),
            ],
        },
    ];
}

/**
 * Fill the menu and the product name with the longest texts of the language picked in the
 * toolbar, and put the previous props back when the story closes.
 */
export function useLongShellTexts(): void {
    const previous = { menu: page.props.menu, app: page.props.app };

    watchEffect(() => {
        const texts = longTexts[page.props.locale as Locale];

        page.props.menu = longMenu(texts);
        page.props.app = { ...(previous.app as Record<string, unknown>), name: texts.product };
    });

    onBeforeUnmount(() => {
        page.props.menu = previous.menu;
        page.props.app = previous.app;
    });
}
