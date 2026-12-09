import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { page } from '../../../../.storybook/mocks/inertia';
import Topbar from './Topbar.vue';

const meta: Meta<typeof Topbar> = {
    title: 'Shell/Topbar',
    component: Topbar,
    parameters: { layout: 'fullscreen' },
};

export default meta;

type Story = StoryObj<typeof Topbar>;

export const Default: Story = {};

/**
 * A product name set by the deployment that does not fit is cut with an ellipsis.
 */
export const LongName: Story = {
    beforeEach: () => {
        const app = page.props.app;

        page.props.app = { name: 'Delivery CRM — центральний склад і всі регіональні депо компанії', version: '1.0.0', localeUrl: '/admin/locale' };

        return () => {
            page.props.app = app;
        };
    },
    render: () => ({ components: { Topbar }, template: '<div class="w-(--layout-screen-md)"><Topbar /></div>' }),
};
