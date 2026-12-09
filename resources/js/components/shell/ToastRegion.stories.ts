import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { toastRegion as region } from '../../../../.storybook/helpers/toasts';
import ToastRegion from './ToastRegion.vue';

const meta: Meta<typeof ToastRegion> = {
    title: 'Shell/ToastRegion',
    component: ToastRegion,
};

export default meta;

type Story = StoryObj<typeof ToastRegion>;

/**
 * Three messages at once, newest on top.
 */
export const Stack: Story = {
    render: region([
        { tone: 'error', message: 'Не вдалося видалити «Київ»: є 3 активні регіони.' },
        { tone: 'success', message: 'Запис «Львів» відновлено.' },
        { tone: 'info', message: 'Курс валют оновлено.' },
    ]),
};
