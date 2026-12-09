import type { Meta, StoryObj } from '@storybook/vue3-vite';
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
