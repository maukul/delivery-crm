import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { computed, ref } from 'vue';
import { localized, narrow, screenViewports, wide } from '../../../../.storybook/helpers/screens';
import { useLongShellTexts } from '../../../../.storybook/helpers/shell';
import AdminLayout from '../../components/shell/AdminLayout.vue';
import Dialog from '../../components/ui/Dialog.vue';
import { useTrans } from '../../lib/i18n';
import Home from '../../pages/Admin/Home.vue';

/**
 * The longest record name a dialog may quote.
 */
const record = { uk: 'Кам’янець-Подільський', ru: 'Каменец-Подольский', en: 'Kamianets-Podilskyi' };

type Kind = 'moveToTrash' | 'forceDelete' | 'discard';

const variants: Record<Kind, 'confirm' | 'irreversible'> = {
    moveToTrash: 'confirm',
    forceDelete: 'irreversible',
    discard: 'irreversible',
};

/**
 * A dialog of the given kind with its interface texts, open over a page of the admin frame.
 */
function dialog(kind: Kind) {
    return () => ({
        components: { AdminLayout, Dialog, Home },
        setup: () => {
            useLongShellTexts();

            const { t } = useTrans();
            const title = localized(record);
            const texts = computed(() => ({
                title: t(`ui.dialogs.${kind}.title`),
                description: t(`ui.dialogs.${kind}.description`, { title: title.value }),
                confirmLabel: t(`ui.dialogs.${kind}.confirm`),
                cancelLabel: kind === 'discard' ? t('ui.dialogs.discard.cancel') : undefined,
            }));

            return { t, texts, variant: variants[kind], open: ref(true) };
        },
        template: `
            <AdminLayout>
                <Home :title="t('ui.home.title')" />
                <Dialog v-model:open="open" :variant="variant" v-bind="texts" />
            </AdminLayout>
        `,
    });
}

const meta: Meta = {
    title: 'Screens/Dialogs',
    parameters: { layout: 'fullscreen', ...screenViewports },
    globals: wide,
};

export default meta;

type Story = StoryObj;

/**
 * Moving to the trash can be undone, so the dialog only asks to confirm.
 */
export const MoveToTrash: Story = { render: dialog('moveToTrash') };

/**
 * A permanent delete is irreversible and says so.
 */
export const ForceDelete: Story = { render: dialog('forceDelete') };

/**
 * Leaving a form with unsaved changes.
 */
export const Discard: Story = { render: dialog('discard') };

export const Narrow: Story = { globals: narrow, render: dialog('forceDelete') };
