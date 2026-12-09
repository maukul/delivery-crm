import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import Pagination from './Pagination.vue';

function story(page: number, total: number) {
    return () => ({
        components: { Pagination },
        setup: () => ({ page: ref(page), total }),
        template: '<div class="w-(--layout-dialog-md)"><Pagination :page="page" :per-page="25" :total="total" @change="page = $event" /></div>',
    });
}

const meta: Meta<typeof Pagination> = {
    title: 'Components/Pagination',
    component: Pagination,
};

export default meta;

type Story = StoryObj<typeof Pagination>;

export const Default: Story = { render: story(2, 1284) };

export const FirstPage: Story = { render: story(1, 1284) };

export const LastPage: Story = { render: story(52, 1284) };

export const SinglePage: Story = { render: story(1, 10) };
