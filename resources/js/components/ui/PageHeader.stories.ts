import type { Meta, StoryObj } from '@storybook/vue3-vite';
import PageHeader, { type PageAction } from './PageHeader.vue';

const create: PageAction = { key: 'create', label: 'Створити', icon: 'plus' };
const trash: PageAction = { key: 'trash', label: 'Кошик', icon: 'trash-2' };
const exportList: PageAction = { key: 'export', label: 'Експортувати', icon: 'file-text' };
const print: PageAction = { key: 'print', label: 'Друкувати', icon: 'printer' };

const meta: Meta<typeof PageHeader> = {
    title: 'Components/PageHeader',
    component: PageHeader,
    args: { title: 'Країни', primaryAction: create },
    render: (args) => ({
        components: { PageHeader },
        setup: () => ({ args }),
        template: '<div class="w-full max-w-(--layout-screen-md)"><PageHeader v-bind="args" /></div>',
    }),
};

export default meta;

type Story = StoryObj<typeof PageHeader>;

export const Default: Story = {};

export const TwoActions: Story = { args: { actions: [trash, exportList] } };

export const ThreeActions: Story = { args: { actions: [trash, exportList, print] } };

export const LongTitle: Story = {
    args: {
        title: 'Кошик: Категорії статусів відправлень міжнародної доставки з митним оформленням',
        actions: [trash, exportList],
    },
};
