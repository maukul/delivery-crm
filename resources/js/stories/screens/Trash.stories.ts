import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { computed, onBeforeUnmount, watchEffect } from 'vue';
import { localized, narrow, screenViewports, useFrameToasts, wide } from '../../../../.storybook/helpers/screens';
import { useLongShellTexts } from '../../../../.storybook/helpers/shell';
import { page } from '../../../../.storybook/mocks/inertia';
import AdminLayout from '../../components/shell/AdminLayout.vue';
import type { TrashAbilities, TrashPage, TrashRow } from '../../components/templates/TrashTemplate.vue';
import type { ToastMessage } from '../../lib/toasts';
import TrashIndex from '../../pages/Admin/Trash/Index.vue';
import type { Locale } from '../../types';

const cities: Record<Locale, string[]> = {
    uk: ['Кам’янець-Подільський', 'Київ', 'Львів', 'Біла Церква', 'Святогірськ', 'Одеса'],
    ru: ['Каменец-Подольский', 'Киев', 'Львов', 'Белая Церковь', 'Святогорск', 'Одесса'],
    en: ['Kamianets-Podilskyi', 'Kyiv', 'Lviv', 'Bila Tserkva', 'Sviatohirsk', 'Odesa'],
};

const section: Record<Locale, { title: string; crumbs: string[] }> = {
    uk: { title: 'Кошик: Міста й селища міського типу', crumbs: ['Головна', 'Населені пункти та адреси доставки', 'Міста й селища міського типу'] },
    ru: { title: 'Корзина: Города и посёлки городского типа', crumbs: ['Главная', 'Населённые пункты и адреса доставки', 'Города и посёлки городского типа'] },
    en: { title: 'Trash: Cities and urban-type settlements', crumbs: ['Home', 'Settlements and delivery addresses', 'Cities and urban-type settlements'] },
};

/**
 * A refused restore: the parent region is still in the trash.
 */
const refusal: Record<Locale, string> = {
    uk: 'Запис не можна відновити, доки батьківський запис «Хмельницька область» у кошику. Спершу відновіть його.',
    ru: 'Запись нельзя восстановить, пока родительская запись «Хмельницкая область» в корзине. Сначала восстановите её.',
    en: 'The record cannot be restored while its parent "Khmelnytskyi region" is in the trash. Restore the parent first.',
};

function rows(names: string[], count: number): TrashRow[] {
    return Array.from({ length: count }, (_, index) => ({
        id: index + 1,
        title: names[index % names.length],
        deleted_at: `2026-12-03T${String(12 - (index % 10)).padStart(2, '0')}:05:00+00:00`,
        restoreUrl: `/admin/cities/trash/${index + 1}/restore`,
        forceDeleteUrl: `/admin/cities/trash/${index + 1}`,
    }));
}

type TrashState = {
    count?: number;
    total?: number;
    search?: string;
    otherLocaleCounts?: Partial<Record<Locale, number>>;
    abilities?: TrashAbilities;
    toasts?: (locale: Locale) => ToastMessage[];
};

/**
 * The trash page as the app renders it, inside the admin frame.
 */
function trash(state: TrashState = {}) {
    return () => ({
        components: { AdminLayout, TrashIndex },
        setup: () => {
            useLongShellTexts();

            const texts = localized(section);
            const names = localized(cities);
            const previous = page.props.breadcrumbs;

            watchEffect(() => {
                page.props.breadcrumbs = [
                    { label: texts.value.crumbs[0], url: '/admin' },
                    { label: texts.value.crumbs[1], url: null },
                    { label: texts.value.crumbs[2], url: '/admin/cities' },
                ];
            });
            onBeforeUnmount(() => (page.props.breadcrumbs = previous));

            const toastsOf = state.toasts;

            if (toastsOf) {
                useFrameToasts(() => toastsOf(page.props.locale as Locale));
            }

            const count = state.count ?? 25;
            const items = computed<TrashPage>(() => ({
                data: rows(names.value, count),
                current_page: 1,
                per_page: 25,
                total: state.total ?? count,
            }));

            return {
                title: computed(() => texts.value.title),
                items,
                search: state.search ?? '',
                otherLocaleCounts: computed(() =>
                    Object.fromEntries(Object.entries(state.otherLocaleCounts ?? {}).filter(([other]) => other !== page.props.locale)),
                ),
                abilities: state.abilities ?? { restore: true, forceDelete: true },
            };
        },
        template: `
            <AdminLayout>
                <TrashIndex
                    :title="title"
                    list-url="/admin/cities"
                    :items="items"
                    :abilities="abilities"
                    :search="search"
                    :other-locale-counts="otherLocaleCounts"
                />
            </AdminLayout>
        `,
    });
}

const meta: Meta = {
    title: 'Screens/Trash',
    parameters: { layout: 'fullscreen', ...screenViewports },
    globals: wide,
};

export default meta;

type Story = StoryObj;

/**
 * A full page of deleted records out of 30, with the longest names.
 */
export const WithData: Story = { render: trash({ total: 30 }) };

export const Empty: Story = { render: trash({ count: 0 }) };

/**
 * A search without matches here, with matches in the other two languages.
 */
export const NothingFound: Story = { render: trash({ count: 0, search: 'zzz', otherLocaleCounts: { uk: 1, ru: 2, en: 3 } }) };

/**
 * A refused restore names its reason in an error message.
 */
export const ActionRefused: Story = {
    render: trash({ count: 3, toasts: (locale) => [{ tone: 'error', message: refusal[locale] }] }),
};

export const Narrow: Story = { globals: narrow, render: trash({ total: 30 }) };
