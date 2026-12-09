<script setup lang="ts">
import {
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogOverlay,
    AlertDialogPortal,
    AlertDialogRoot,
    AlertDialogTitle,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import { computed, useTemplateRef } from 'vue';
import { useTrans } from '../../lib/i18n';
import Button from './Button.vue';

const props = withDefaults(
    defineProps<{
        /**
         * `confirm` — a reversible action; `irreversible` — the action cannot be undone (dangerous button);
         * `form` — a short form of up to six fields.
         */
        variant?: 'confirm' | 'irreversible' | 'form';
        /**
         * A question, such as «Перенести в кошик?».
         */
        title: string;
        description?: string;
        /**
         * The action button repeats the action, not «Yes».
         */
        confirmLabel: string;
        cancelLabel?: string;
        /**
         * Process text of the action button while it runs.
         */
        processingLabel?: string;
        /**
         * The action is running: the button shows it, presses are ignored and the dialog cannot be closed.
         */
        processing?: boolean;
        /**
         * Return focus to the control that opened the dialog when it closes; turn off to move focus elsewhere.
         */
        restoreFocus?: boolean;
    }>(),
    {
        variant: 'confirm',
        description: undefined,
        cancelLabel: undefined,
        processingLabel: undefined,
        processing: false,
        restoreFocus: true,
    },
);

const open = defineModel<boolean>('open', { required: true });

const emit = defineEmits<{
    confirm: [];
    /**
     * Closed without the action: by «Cancel», the close button or Esc.
     */
    cancel: [];
}>();

defineSlots<{
    /**
     * Extra content under the description, or the fields of a form dialog.
     */
    default?: () => unknown;
}>();

const { t } = useTrans();

const form = useTemplateRef<HTMLFormElement>('form');

const isForm = computed<boolean>(() => props.variant === 'form');

const parts = computed(() =>
    isForm.value
        ? { Root: DialogRoot, Portal: DialogPortal, Overlay: DialogOverlay, Content: DialogContent, Title: DialogTitle, Description: DialogDescription }
        : {
              Root: AlertDialogRoot,
              Portal: AlertDialogPortal,
              Overlay: AlertDialogOverlay,
              Content: AlertDialogContent,
              Title: AlertDialogTitle,
              Description: AlertDialogDescription,
          },
);

function setOpen(value: boolean): void {
    if (value || props.processing) {
        return;
    }

    open.value = false;
    emit('cancel');
}

/**
 * A confirmation opens with focus on «Cancel»; a form dialog — in its first field.
 */
function focusOnOpen(event: Event): void {
    event.preventDefault();

    const target = isForm.value
        ? form.value?.querySelector<HTMLElement>('[data-dialog-body] :is(input, textarea, select, button, [tabindex]):not([disabled]):not([tabindex="-1"])')
        : null;

    (target ?? form.value?.querySelector<HTMLElement>('[data-dialog-cancel]'))?.focus();
}

function closeAutoFocus(event: Event): void {
    if (!props.restoreFocus) {
        event.preventDefault();
    }
}

function confirm(): void {
    if (!props.processing) {
        emit('confirm');
    }
}
</script>

<template>
    <component :is="parts.Root" :open="open" @update:open="setOpen">
        <component :is="parts.Portal">
            <component :is="parts.Overlay" class="fixed inset-0 z-20 bg-overlay" />
            <component
                :is="parts.Content"
                class="fixed top-1/2 left-1/2 z-20 flex max-h-[calc(100dvh-2rem)] w-[calc(100vw-2rem)] -translate-x-1/2 -translate-y-1/2 flex-col rounded-md bg-surface text-text shadow-3"
                :class="isForm ? 'max-w-(--layout-dialog-md)' : 'max-w-(--layout-dialog-sm)'"
                v-bind="description ? {} : { 'aria-describedby': undefined }"
                @open-auto-focus="focusOnOpen"
                @close-auto-focus="closeAutoFocus"
                @interact-outside.prevent
            >
                <form ref="form" class="flex min-h-0 flex-col" novalidate @submit.prevent="confirm">
                    <header class="flex items-start justify-between gap-3 px-4 pt-4">
                        <component :is="parts.Title" class="min-w-0 text-section-title break-words">{{ title }}</component>
                        <Button variant="quiet" size="compact" icon="x" :label="t('ui.common.close')" @click="setOpen(false)" />
                    </header>
                    <div data-dialog-body class="flex min-h-0 flex-col gap-3 overflow-y-auto px-4 pt-2 pb-4">
                        <component :is="parts.Description" v-if="description" class="text-body break-words">{{ description }}</component>
                        <slot />
                    </div>
                    <footer class="flex flex-wrap justify-end gap-2 border-t border-border px-4 py-3">
                        <Button data-dialog-cancel @click="setOpen(false)">{{ cancelLabel ?? t('ui.common.cancel') }}</Button>
                        <Button
                            type="submit"
                            :variant="variant === 'irreversible' ? 'danger' : 'primary'"
                            :loading="processing"
                            :loading-text="processingLabel"
                            data-dialog-confirm
                        >
                            {{ confirmLabel }}
                        </Button>
                    </footer>
                </form>
            </component>
        </component>
    </component>
</template>
