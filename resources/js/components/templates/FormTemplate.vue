<script setup lang="ts" generic="TForm extends object">
import { router, type InertiaForm } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, ref, useTemplateRef } from 'vue';
import { useTrans } from '../../lib/i18n';
import { navigationHistory } from '../../lib/navigation-history';
import { toasts } from '../../lib/toasts';
import { unsavedGuard } from '../../lib/unsaved-guard';
import ErrorSummary, { type FormError } from '../form/ErrorSummary.vue';
import type { Breadcrumb } from '../ui/Breadcrumbs.vue';
import Button from '../ui/Button.vue';
import Dialog from '../ui/Dialog.vue';
import AdminPage from './AdminPage.vue';

const props = withDefaults(
    defineProps<{
        title: string;
        /**
         * Levels after the menu item, such as «Edit: Kyiv».
         */
        breadcrumbs?: Breadcrumb[];
        /**
         * The form of the page, from `useForm`. Fields bind to it; the template sends it.
         */
        form: InertiaForm<TForm>;
        method: 'post' | 'put' | 'patch';
        /**
         * Where the form is sent.
         */
        action: string;
        /**
         * The list of the section, where «Cancel» leads when the form was opened from no admin page.
         */
        listUrl: string;
        /**
         * Ask the transfer question at once with this count, for stories; the form must have the `transfer` error.
         */
        defaultTransferCount?: number;
    }>(),
    { breadcrumbs: () => [], defaultTransferCount: undefined },
);

defineSlots<{
    /**
     * Groups of fields. A field's control id is `field-<key>`, and `field-<key>-<locale>` in a translation
     * field, so the error summary can lead to it.
     */
    default?: () => unknown;
}>();

const { t } = useTrans();

const summary = useTemplateRef<InstanceType<typeof ErrorSummary>>('summary');

/**
 * The error under which the server asks to confirm moving the children along with a new parent.
 * It belongs to no field: the form asks it in a dialog.
 */
const TRANSFER_ERROR = 'transfer';

/**
 * Errors of the last answer, linked to their fields. The transfer question goes to its dialog; without
 * the count to confirm it stays in the summary, so the save never fails silently.
 */
const errors = computed<FormError[]>(() =>
    Object.entries(props.form.errors as Record<string, string | undefined>)
        .filter((entry): entry is [string, string] => typeof entry[1] === 'string' && (entry[0] !== TRANSFER_ERROR || transferCount.value === null))
        .map(([field, message]) => ({ field, message, id: controlId(field) })),
);

function controlId(field: string): string {
    const translation = field.match(/^(.+)\.(uk|ru|en)$/);

    return translation ? `field-${translation[1]}-${translation[2]}` : `field-${field}`;
}

/**
 * After a save the form takes the saved values as its defaults, so it has no changes until the next edit,
 * also when the page that answers is this form again.
 */
const unregister = unsavedGuard.register(() => props.form.isDirty);

onBeforeUnmount(unregister);

/**
 * The «Close without saving?» question, open while the guard waits for the answer.
 */
const discardOpen = ref<boolean>(false);
let answerDiscard: ((discard: boolean) => void) | null = null;

unsavedGuard.setAsker(
    () =>
        new Promise<boolean>((resolve) => {
            answerDiscard = resolve;
            discardOpen.value = true;
        }),
);

function answer(discard: boolean): void {
    discardOpen.value = false;
    answerDiscard?.(discard);
    answerDiscard = null;
}

onBeforeUnmount(() => answer(true));

/**
 * The question «Move the children too?», with the count the server expects back on confirmation.
 */
const transferMessage = computed<string>(() => (props.form.errors as Record<string, string | undefined>)[TRANSFER_ERROR] ?? '');

const transferCount = ref<number | null>(props.defaultTransferCount ?? null);
const transferOpen = ref<boolean>(transferCount.value !== null && transferMessage.value !== '');

/**
 * Send the form; after a confirmed transfer it carries the count the staff member agreed to.
 */
function save(transferConfirmed: number | null = null): void {
    if (props.form.processing) {
        return;
    }

    // A new answer brings its own count; an old one must not confirm a different transfer.
    transferCount.value = null;
    props.form.transform((data) => (transferConfirmed === null ? data : { ...data, transfer_confirmed: transferConfirmed }));

    props.form.submit(props.method, props.action, {
        preserveScroll: true,
        onFlash: (flash) => {
            transferCount.value = flash.transfer?.count ?? null;
        },
        onError: (errors) => {
            if (errors[TRANSFER_ERROR] !== undefined && transferCount.value !== null) {
                transferOpen.value = true;

                return;
            }

            transferOpen.value = false;
            void nextTick(() => summary.value?.focus());
        },
        onSuccess: () => {
            transferOpen.value = false;
        },
        onHttpException: (response) => {
            if (response.status !== 419) {
                return;
            }

            toasts.push({ tone: 'error', message: t('ui.form.sessionExpired') });
            // A GET renews the session protection, so saving again passes; the form keeps what was typed.
            router.reload({ only: [] });

            return false;
        },
        onNetworkError: () => {
            toasts.push({ tone: 'error', message: t('ui.errors.network') });

            return false;
        },
    });
}

/**
 * «Cancel» in the transfer question: nothing is saved and the form keeps what was typed.
 */
function keepEditing(): void {
    transferOpen.value = false;
    transferCount.value = null;
    props.form.clearErrors(TRANSFER_ERROR as never);
}

function cancel(): void {
    router.visit(navigationHistory.previous() ?? props.listUrl);
}
</script>

<template>
    <AdminPage :title="title" :breadcrumbs="breadcrumbs">
        <form class="flex max-w-(--layout-screen-md) flex-col gap-4" novalidate @submit.prevent="save()">
            <ErrorSummary ref="summary" :errors="errors" />
            <slot />
            <div class="flex flex-wrap items-center gap-2">
                <Button type="submit" variant="primary" :loading="form.processing" :loading-text="t('ui.form.saving')" data-action="save">
                    {{ t('ui.form.save') }}
                </Button>
                <Button data-action="cancel" @click="cancel">{{ t('ui.common.cancel') }}</Button>
            </div>
        </form>
        <Dialog
            :open="discardOpen"
            variant="irreversible"
            :title="t('ui.dialogs.discard.title')"
            :description="t('ui.dialogs.discard.description')"
            :confirm-label="t('ui.dialogs.discard.confirm')"
            :cancel-label="t('ui.dialogs.discard.cancel')"
            @update:open="(open) => !open && answer(false)"
            @confirm="answer(true)"
        />
        <Dialog
            :open="transferOpen"
            variant="confirm"
            :title="t('ui.form.transfer.title')"
            :description="transferMessage"
            :confirm-label="t('ui.form.transfer.confirm')"
            :processing-label="t('ui.form.transfer.processing')"
            :processing="form.processing"
            @update:open="(open) => !open && keepEditing()"
            @confirm="save(transferCount)"
        />
    </AdminPage>
</template>
