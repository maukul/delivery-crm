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
    }>(),
    { breadcrumbs: () => [] },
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
 * Errors of the last answer, linked to their fields.
 */
const errors = computed<FormError[]>(() =>
    Object.entries(props.form.errors as Record<string, string | undefined>)
        .filter((entry): entry is [string, string] => typeof entry[1] === 'string')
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

function save(): void {
    if (props.form.processing) {
        return;
    }

    props.form.submit(props.method, props.action, {
        preserveScroll: true,
        onError: () => {
            void nextTick(() => summary.value?.focus());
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

function cancel(): void {
    router.visit(navigationHistory.previous() ?? props.listUrl);
}
</script>

<template>
    <AdminPage :title="title" :breadcrumbs="breadcrumbs">
        <form class="flex max-w-(--layout-screen-md) flex-col gap-4" novalidate @submit.prevent="save">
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
    </AdminPage>
</template>
