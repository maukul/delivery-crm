import type { Meta, StoryObj } from '@storybook/vue3-vite';
import ErrorTemplate from './ErrorTemplate.vue';

const meta: Meta<typeof ErrorTemplate> = {
    title: 'Templates/ErrorTemplate',
    component: ErrorTemplate,
    parameters: { layout: 'fullscreen' },
};

export default meta;

type Story = StoryObj<typeof ErrorTemplate>;

export const NotFound: Story = {
    args: {
        status: 404,
        title: 'Сторінку не знайдено',
        description: 'За цією адресою нічого немає: її могли змінити або видалити.',
        action: 'Перевірте адресу або поверніться на головну.',
        homeUrl: '/admin',
    },
};

/**
 * An expired session offers to reload the page first.
 */
export const SessionExpired: Story = {
    args: {
        status: 419,
        title: 'Сесія застаріла',
        description: 'Сторінка була відкрита задовго, і захист сесії більше не діє.',
        action: 'Оновіть сторінку й повторіть дію.',
        homeUrl: '/admin',
        canReload: true,
    },
};
