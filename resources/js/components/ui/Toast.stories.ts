import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { toastRegion as region } from '../../../../.storybook/helpers/toasts';
import Toast from './Toast.vue';

const meta: Meta<typeof Toast> = {
    title: 'Components/Toast',
    component: Toast,
};

export default meta;

type Story = StoryObj<typeof Toast>;

export const Success: Story = { render: region([{ tone: 'success', message: 'Запис «Київ» відновлено.' }]) };

export const Info: Story = { render: region([{ tone: 'info', message: 'Курс валют оновлено.' }]) };

export const Warning: Story = { render: region([{ tone: 'warning', message: 'Запис уже змінено в іншому вікні. Оновіть сторінку.' }]) };

export const Error: Story = {
    render: region([{ tone: 'error', message: 'Не вдалося видалити «Київ»: є 3 активні регіони. Спершу видаліть їх.' }]),
};

export const LongText: Story = {
    render: region([
        {
            tone: 'error',
            message: 'Не вдалося перенести в кошик «Дніпропетровська область (історична назва до 2016 року)»: є 12 активних населених пунктів і 4 відділення. Спершу перенесіть їх у кошик.',
        },
    ]),
};
