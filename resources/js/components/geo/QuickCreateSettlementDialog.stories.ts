import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import type { QuickCreateResult, SettlementSender } from './quick-create';
import QuickCreateSettlementDialog from './QuickCreateSettlementDialog.vue';

const place = {
    country: { id: 1, label: 'Україна (UA)' },
    region: { id: 2, label: 'Київська' },
    district: { id: 3, label: 'Бориспільський (Київська)' },
};

const answers = (result: QuickCreateResult): SettlementSender => () => Promise.resolve(result);

/**
 * Press «Add» once the dialog is shown, so the story stays at what the answer brings.
 */
async function send(): Promise<void> {
    await new Promise((resolve) => setTimeout(resolve));
    document.querySelector<HTMLElement>('[data-dialog-confirm]')?.click();
}

const meta: Meta<typeof QuickCreateSettlementDialog> = {
    title: 'Geo/QuickCreateSettlementDialog',
    component: QuickCreateSettlementDialog,
    args: {
        action: '/admin/geo/lookup/settlements',
        lookupUrls: { country: '/admin/geo/lookup/countries', region: '/admin/geo/lookup/regions', district: '/admin/geo/lookup/districts' },
        name: 'Гора',
        ...place,
    },
    render: (args) => ({
        components: { QuickCreateSettlementDialog },
        setup: () => ({ args, open: ref(true) }),
        template: '<QuickCreateSettlementDialog v-bind="args" v-model:open="open" />',
    }),
};

export default meta;

type Story = StoryObj<typeof QuickCreateSettlementDialog>;

export const Default: Story = {};

/**
 * The form it was opened from has no place chosen; the region waits for the country.
 */
export const WithoutPlace: Story = { args: { country: null, region: null, district: null } };

export const WithErrors: Story = {
    args: {
        name: '',
        country: null,
        region: null,
        district: null,
        sender: answers({
            type: 'invalid',
            errors: { 'name.uk': 'Поле Назва (українська) є обов’язковим.', country_id: 'Поле Країна є обов’язковим.', postal_code: 'Поштовий індекс України — 5 цифр.' },
        }),
    },
    play: send,
};

/**
 * Such a settlement already exists and can be chosen instead.
 */
export const Duplicate: Story = {
    args: { sender: answers({ type: 'duplicate', item: { id: 4, label: 'с. Гора (Бориспільський, Київська)' } }) },
    play: send,
};

export const Processing: Story = { args: { sender: () => new Promise<QuickCreateResult>(() => {}) }, play: send };

export const Failed: Story = { args: { sender: answers({ type: 'failed', status: null }) }, play: send };
