import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import SearchField from './SearchField.vue';

function story(value: string) {
    return () => ({
        components: { SearchField },
        setup: () => ({ query: ref(value), searched: ref(value) }),
        template: `
            <div class="flex flex-col gap-2">
                <SearchField v-model="query" @search="searched = $event" />
                <p class="text-small text-text-muted">search: «{{ searched }}»</p>
            </div>
        `,
    });
}

const meta: Meta<typeof SearchField> = {
    title: 'Components/SearchField',
    component: SearchField,
};

export default meta;

type Story = StoryObj<typeof SearchField>;

export const Default: Story = { render: story('') };

export const WithQuery: Story = { render: story('київ') };

export const Focus: Story = { render: story(''), parameters: { pseudo: { focusVisible: ['input'] } } };
