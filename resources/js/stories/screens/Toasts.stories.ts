import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { localized, narrow, screenViewports, useFrameToasts, wide } from '../../../../.storybook/helpers/screens';
import { useLongShellTexts } from '../../../../.storybook/helpers/shell';
import AdminLayout from '../../components/shell/AdminLayout.vue';
import { useTrans } from '../../lib/i18n';
import type { ToastMessage, ToastTone } from '../../lib/toasts';
import Home from '../../pages/Admin/Home.vue';

/**
 * Sample messages of each tone, the longest the app sends.
 */
const messages = {
    uk: {
        success: 'Запис «Кам’янець-Подільський» відновлено.',
        info: 'Запис «Кам’янець-Подільський» переміщено в кошик.',
        warning: 'Запис уже змінено в іншому вікні',
        error: 'Запис не можна видалити остаточно, доки на нього посилаються інші записи: Вулиці, провулки й площі — 12, Депо — 3.',
    },
    ru: {
        success: 'Запись «Каменец-Подольский» восстановлена.',
        info: 'Запись «Каменец-Подольский» перемещена в корзину.',
        warning: 'Запись уже изменена в другом окне',
        error: 'Запись нельзя удалить окончательно, пока на неё ссылаются другие записи: Улицы, переулки и площади — 12, Депо — 3.',
    },
    en: {
        success: 'The record "Kamianets-Podilskyi" was restored.',
        info: 'The record "Kamianets-Podilskyi" was moved to the trash.',
        warning: 'The record has already been changed in another window',
        error: 'The record cannot be deleted for good while other records refer to it: Streets, lanes and squares — 12, Depots — 3.',
    },
};

/**
 * Messages of the given tones in the toast region of the admin frame.
 */
function region(tones: ToastTone[]) {
    return () => ({
        components: { AdminLayout, Home },
        setup: () => {
            useLongShellTexts();

            const texts = localized(messages);

            useFrameToasts(() => tones.map((tone): ToastMessage => ({ tone, message: texts.value[tone] })));

            return useTrans();
        },
        template: `<AdminLayout><Home :title="t('ui.home.title')" /></AdminLayout>`,
    });
}

const meta: Meta = {
    title: 'Screens/Toasts',
    parameters: { layout: 'fullscreen', ...screenViewports },
    globals: wide,
};

export default meta;

type Story = StoryObj;

export const Success: Story = { render: region(['success']) };

export const Info: Story = { render: region(['info']) };

export const Warning: Story = { render: region(['warning']) };

export const Error: Story = { render: region(['error']) };

/**
 * Three at once, the most the region shows, newest on top.
 */
export const Stack: Story = { render: region(['success', 'warning', 'error']) };

export const Narrow: Story = { globals: narrow, render: region(['success', 'warning', 'error']) };
