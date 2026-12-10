import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { computed } from 'vue';
import { useLongShellTexts } from '../../../../.storybook/helpers/shell';
import { narrow, screenViewports, wide } from '../../../../.storybook/helpers/screens';
import { page } from '../../../../.storybook/mocks/inertia';
import ErrorPage from '../../pages/Admin/Error.vue';

const meta: Meta = {
    title: 'Screens/Errors',
    parameters: { layout: 'fullscreen', ...screenViewports },
    globals: wide,
};

export default meta;

type Story = StoryObj;

/**
 * The error page as the app renders it: no admin frame, texts in the picked language.
 */
function error(status: number) {
    return () => ({
        components: { ErrorPage },
        setup: () => {
            useLongShellTexts();

            return {
                status,
                group: status >= 500 ? 'server' : 'client',
                app: computed(() => page.props.app as { name: string; version: string }),
            };
        },
        template: '<ErrorPage :status="status" :group="group" home-url="/admin" :app="app" />',
    });
}

export const Forbidden: Story = { render: error(403) };

export const NotFound: Story = { render: error(404) };

export const SessionExpired: Story = { render: error(419) };

export const ServerError: Story = { render: error(500) };

export const Maintenance: Story = { render: error(503) };

/**
 * A code without its own explanation falls back to the text of its group.
 */
export const OtherCode: Story = { render: error(422) };

export const Narrow: Story = { globals: narrow, render: error(404) };
