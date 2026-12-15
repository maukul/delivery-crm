import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import FormField from '../form/FormField.vue';
import type { LookupFetcher, LookupValue } from '../form/lookup';
import LookupField from '../form/LookupField.vue';
import FilterPanel from './FilterPanel.vue';

function story(activeCount: number) {
    return () => ({
        components: { FilterPanel },
        setup: () => ({ activeCount }),
        template: `
            <div class="max-w-(--layout-screen-md) rounded-md border border-border bg-surface p-4">
                <FilterPanel :active-count="activeCount">
                    <label class="flex flex-col gap-1 text-label text-text">Код
                        <input class="focus-ring h-8 rounded-sm border border-border-field bg-surface px-2 text-body" value="UA" />
                    </label>
                    <label class="flex flex-col gap-1 text-label text-text">Регіон
                        <input class="focus-ring h-8 rounded-sm border border-border-field bg-surface px-2 text-body" />
                    </label>
                </FilterPanel>
            </div>
        `,
    });
}

const meta: Meta<typeof FilterPanel> = {
    title: 'Components/FilterPanel',
    component: FilterPanel,
};

export default meta;

type Story = StoryObj<typeof FilterPanel>;

export const NoFilters: Story = { render: story(0) };

export const ActiveFilters: Story = { render: story(2) };

const regions: LookupFetcher = () => Promise.resolve({ items: [{ id: 1, label: 'Київська' }, { id: 2, label: 'Львівська' }], hasMore: false });

const districts: LookupFetcher = (url) =>
    Promise.resolve({
        items: url.includes('region=2') ? [{ id: 12, label: 'Львівський (Львівська)' }] : [{ id: 11, label: 'Бориспільський (Київська)' }],
        hasMore: false,
    });

/**
 * Filters chosen from reference books on the server; choosing another region clears the district.
 */
export const LookupFilters: Story = {
    render: () => ({
        components: { FilterPanel, FormField, LookupField },
        setup: () => ({
            region: ref<LookupValue | null>({ id: 1, label: 'Київська' }),
            district: ref<LookupValue | null>({ id: 11, label: 'Бориспільський (Київська)' }),
            regions,
            districts,
        }),
        template: `
            <div class="max-w-(--layout-screen-md) rounded-md border border-border bg-surface p-4 pb-48">
                <FilterPanel :active-count="[region, district].filter(Boolean).length">
                    <FormField id="filter-region" label="Область">
                        <LookupField v-model="region" endpoint="/admin/geo/lookup/regions" :fetcher="regions" />
                    </FormField>
                    <FormField id="filter-district" label="Район">
                        <LookupField v-model="district" endpoint="/admin/geo/lookup/districts" :constraints="{ region: region?.id }" :fetcher="districts" />
                    </FormField>
                </FilterPanel>
            </div>
        `,
    }),
};
