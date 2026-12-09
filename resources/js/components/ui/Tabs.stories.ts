import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import Tabs, { type TabItem } from './Tabs.vue';

const tabs: TabItem[] = [
    { value: 'main', label: 'Основне' },
    { value: 'address', label: 'Адреса' },
    { value: 'contacts', label: 'Контакти' },
    { value: 'history', label: 'Історія змін' },
];

function story(items: TabItem[], active = 'main') {
    return () => ({
        components: { Tabs },
        setup: () => ({ items, active: ref(active) }),
        template: `
            <div class="w-(--layout-dialog-md)">
                <Tabs v-model="active" :tabs="items" label="Розділи запису">
                    <template #panel="{ tab }">
                        <p class="text-body text-text">Розділ «{{ tab.label }}».</p>
                    </template>
                </Tabs>
            </div>
        `,
    });
}

const meta: Meta<typeof Tabs> = {
    title: 'Components/Tabs',
    component: Tabs,
};

export default meta;

type Story = StoryObj<typeof Tabs>;

export const Default: Story = { render: story(tabs) };

export const Hover: Story = { render: story(tabs), parameters: { pseudo: { hover: ['[role=tab]'] } } };

export const Focus: Story = { render: story(tabs, 'address'), parameters: { pseudo: { focusVisible: ['[role=tab][data-state=active]'] } } };

export const Pressed: Story = { render: story(tabs), parameters: { pseudo: { active: ['[role=tab]'] } } };

export const WithError: Story = {
    render: story([tabs[0], { ...tabs[1], error: true }, { ...tabs[2], error: true }, tabs[3]]),
};

export const Disabled: Story = {
    render: story([tabs[0], tabs[1], { ...tabs[2], disabled: true }, tabs[3]]),
};
