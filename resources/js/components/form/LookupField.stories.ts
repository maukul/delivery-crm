import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import Button from '../ui/Button.vue';
import FormField from './FormField.vue';
import type { LookupFetcher, LookupPage, LookupValue } from './lookup';
import LookupField from './LookupField.vue';

const settlements: LookupPage = {
    items: [
        { id: 1, label: 'м. Київ (Україна)' },
        { id: 2, label: 'с. Київець (Миколаївський, Львівська)' },
        { id: 3, label: 'с. Київське (Тернопільський, Тернопільська)' },
    ],
    hasMore: false,
};

const answers = {
    results: (() => Promise.resolve(settlements)) satisfies LookupFetcher,
    nothing: (() => Promise.resolve({ items: [], hasMore: false })) satisfies LookupFetcher,
    pending: (() => new Promise<LookupPage>(() => {})) satisfies LookupFetcher,
    failure: (() => Promise.reject(new globalThis.Error('offline'))) satisfies LookupFetcher,
};

function story(value: LookupValue | null, input: Record<string, unknown> = {}, field: Record<string, unknown> = {}) {
    return () => ({
        components: { LookupField, FormField },
        setup: () => ({ value: ref(value), input: { endpoint: '/admin/geo/lookup/settlements', fetcher: answers.results, ...input }, field: { label: 'Населений пункт', ...field } }),
        template: '<div class="w-(--layout-field) pb-64"><FormField v-bind="field"><LookupField v-bind="input" v-model="value" /></FormField></div>',
    });
}

const meta: Meta<typeof LookupField> = { title: 'Form/LookupField', component: LookupField };

export default meta;

type Story = StoryObj<typeof LookupField>;

export const Default: Story = { render: story(null) };

/**
 * Fewer characters than the lookup needs.
 */
export const TypeMore: Story = { render: story(null, { defaultOpen: true }) };

export const Loading: Story = { render: story(null, { defaultOpen: true, minLength: 0, fetcher: answers.pending }) };

export const Results: Story = { render: story(null, { defaultOpen: true, minLength: 0 }) };

export const NothingFound: Story = { render: story(null, { defaultOpen: true, minLength: 0, fetcher: answers.nothing }) };

/**
 * A form that may add the missing record offers it under the message.
 */
export const EmptyAction: Story = {
    render: () => ({
        components: { Button, FormField, LookupField },
        setup: () => ({ value: ref(null), fetcher: answers.nothing }),
        template: `
            <div class="w-(--layout-field) pb-64">
                <FormField label="Населений пункт">
                    <LookupField v-model="value" endpoint="/admin/geo/lookup/settlements" :fetcher="fetcher" :min-length="0" default-open>
                        <template #empty-action><Button size="compact" icon="plus">Додати населений пункт</Button></template>
                    </LookupField>
                </FormField>
            </div>
        `,
    }),
};

/**
 * The list failed to load; «Retry» asks again.
 */
export const LoadError: Story = { render: story(null, { defaultOpen: true, minLength: 0, fetcher: answers.failure }) };

export const Selected: Story = { render: story({ id: 1, label: 'м. Київ (Україна)' }) };

/**
 * A saved value whose record went to the trash keeps its label and a mark.
 */
export const Trashed: Story = { render: story({ id: 4, label: 'с. Гора (Бориспільський, Київська)', trashed: true }) };

/**
 * A field that waits for its parent, such as a street before the settlement.
 */
export const Disabled: Story = { render: story(null, { disabled: true, placeholder: 'Спершу виберіть населений пункт' }, { label: 'Вулиця' }) };

export const Error: Story = { render: story(null, {}, { required: true, error: 'Виберіть населений пункт зі списку.' }) };
