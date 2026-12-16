<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useTrans } from '../../lib/i18n';
import { toasts } from '../../lib/toasts';
import AdminPage from '../templates/AdminPage.vue';
import ChangeHistory, { type HistoryEvent } from '../ui/ChangeHistory.vue';
import Dialog from '../ui/Dialog.vue';
import type { PageAction } from '../ui/PageHeader.vue';
import Panel from '../ui/Panel.vue';

const props = defineProps<{
    title: string;
    listUrl: string;
    editUrl: string;
    destroyUrl: string;
    abilities: { update: boolean; delete: boolean };
    history: HistoryEvent[];
}>();

defineSlots<{
    /**
     * The fields of the record, as a description list.
     */
    default: () => unknown;
}>();

const { t } = useTrans();

const confirming = ref<boolean>(false);
const processing = ref<boolean>(false);

const primaryAction = computed<PageAction | undefined>(() =>
    props.abilities.update ? { key: 'edit', label: t('ui.list.actions.edit'), icon: 'pencil', href: props.editUrl } : undefined,
);

const actions = computed<PageAction[]>(() => (props.abilities.delete ? [{ key: 'delete', label: t('ui.list.actions.delete'), icon: 'trash-2' }] : []));

function onAction(key: string): void {
    if (key === 'delete') {
        confirming.value = true;
    }
}

/**
 * Move the record to the trash and open the list: the page of a record in the trash is gone.
 * A refusal, such as active children, stays here with its toast.
 */
function moveToTrash(): void {
    if (processing.value) {
        return;
    }

    processing.value = true;

    router.delete(props.destroyUrl, {
        data: { redirect: props.listUrl },
        onHttpException: (response) => {
            if (response.status !== 419) {
                return;
            }

            toasts.push({ tone: 'error', message: t('ui.errors.sessionExpired') });
            router.reload({ only: [] });

            return false;
        },
        onNetworkError: () => {
            toasts.push({ tone: 'error', message: t('ui.errors.network') });

            return false;
        },
        onFinish: () => {
            processing.value = false;
            confirming.value = false;
        },
    });
}
</script>

<template>
    <AdminPage :title="title" :breadcrumbs="[{ label: title }]" :primary-action="primaryAction" :actions="actions" @action="onAction">
        <div class="flex flex-col gap-4">
            <Panel :title="t('ui.geo.groups.main')">
                <dl class="grid grid-cols-1 gap-x-4 gap-y-2 text-body md:grid-cols-[auto_minmax(0,1fr)]">
                    <slot />
                </dl>
            </Panel>
            <Panel :title="t('ui.history.title')">
                <ChangeHistory :events="history" />
            </Panel>
        </div>
        <Dialog
            v-model:open="confirming"
            variant="confirm"
            :title="t('ui.dialogs.moveToTrash.title')"
            :description="t('ui.dialogs.moveToTrash.description', { title })"
            :confirm-label="t('ui.dialogs.moveToTrash.confirm')"
            :processing-label="t('ui.dialogs.moveToTrash.processing')"
            :processing="processing"
            @confirm="moveToTrash"
        />
    </AdminPage>
</template>
