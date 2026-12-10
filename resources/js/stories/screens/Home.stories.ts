import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { useLongShellTexts } from '../../../../.storybook/helpers/shell';
import { narrow, screenViewports, wide } from '../../../../.storybook/helpers/screens';
import AdminLayout from '../../components/shell/AdminLayout.vue';
import { useTrans } from '../../lib/i18n';
import Home from '../../pages/Admin/Home.vue';

const meta: Meta = {
    title: 'Screens/Home',
    parameters: { layout: 'fullscreen', ...screenViewports },
};

export default meta;

type Story = StoryObj;

/**
 * The home page as the app renders it, inside the admin frame.
 */
const home = () => ({
    components: { AdminLayout, Home },
    setup: () => {
        useLongShellTexts();

        const { t } = useTrans();

        return { t };
    },
    template: '<AdminLayout><Home :title="t(\'ui.home.title\')" /></AdminLayout>',
});

export const Wide: Story = { globals: wide, render: home };

export const Narrow: Story = { globals: narrow, render: home };
