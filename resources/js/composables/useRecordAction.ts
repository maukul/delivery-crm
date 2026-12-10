import { router } from '@inertiajs/vue3';
import { computed, nextTick, ref, type Ref, type WritableComputedRef } from 'vue';
import { useTrans } from '../lib/i18n';
import { focusAfterRowAction } from '../lib/record-focus';
import { toasts } from '../lib/toasts';
import { readListQuery } from '../lib/url-state';

/**
 * An action on one record that a dialog confirms: move to the trash, restore or delete permanently.
 */
export type RecordAction = {
    id: number | string;
    /**
     * The record name the dialog shows.
     */
    title: string;
    url: string;
    method: 'patch' | 'delete';
    /**
     * Name of the action control in each row (`data-action`), where focus goes afterwards.
     */
    action: string;
    /**
     * The control that opened the dialog.
     */
    trigger: HTMLElement | null;
};

export type RecordActionState = {
    /**
     * The record the open dialog acts on; null while no dialog is open.
     */
    target: Ref<RecordAction | null>;
    /**
     * Two-way flag for the dialog: closing it without the action forgets the record.
     */
    open: WritableComputedRef<boolean>;
    processing: Ref<boolean>;
    /**
     * Whether the dialog returns focus to its trigger: not after the action, which moves focus itself.
     */
    restoreFocus: Ref<boolean>;
    ask: (action: RecordAction) => void;
    confirm: () => void;
};

/**
 * One confirmed action on a table row at a time.
 *
 * The dialog acts only on the record it was opened for. After the server answers, the dialog closes
 * and focus moves by the row rules; an expired session or a lost connection keeps the dialog open
 * so the action can be repeated.
 */
export function useRecordAction(): RecordActionState {
    const { t } = useTrans();

    const target = ref<RecordAction | null>(null);
    const processing = ref<boolean>(false);
    const restoreFocus = ref<boolean>(true);

    const open = computed<boolean>({
        get: () => target.value !== null,
        set: (value) => {
            if (!value && !processing.value) {
                target.value = null;
            }
        },
    });

    function ask(action: RecordAction): void {
        if (processing.value) {
            return;
        }

        restoreFocus.value = true;
        target.value = action;
    }

    function confirm(): void {
        const action = target.value;

        if (action === null || processing.value) {
            return;
        }

        const row = action.trigger?.closest<HTMLElement>('[data-row-id]') ?? null;
        const table = row?.closest<HTMLElement>('[role="region"]') ?? null;
        const neighbours = {
            row: String(action.id),
            next: row?.nextElementSibling?.getAttribute('data-row-id') ?? null,
            prev: row?.previousElementSibling?.getAttribute('data-row-id') ?? null,
        };
        const pageBefore = readListQuery(window.location.href).page;

        processing.value = true;

        router.visit(action.url, {
            method: action.method,
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                restoreFocus.value = false;
                processing.value = false;
                target.value = null;

                void nextTick(() => {
                    const rows = [...(table?.querySelectorAll<HTMLElement>('[data-row-id]') ?? [])].map((element) => element.dataset.rowId ?? '');
                    const focus = focusAfterRowAction({
                        ...neighbours,
                        rows,
                        pageChanged: readListQuery(window.location.href).page !== pageBefore,
                    });

                    const element =
                        focus === 'heading'
                            ? document.querySelector<HTMLElement>('#content h1')
                            : table?.querySelector<HTMLElement>(`[data-row-id="${CSS.escape(focus.row)}"] [data-action="${action.action}"]`);

                    element?.focus();
                });
            },
            onHttpException: (response) => {
                if (response.status !== 419) {
                    return;
                }

                toasts.push({ tone: 'error', message: t('ui.errors.sessionExpired') });
                // A GET renews the session protection, so the next try passes.
                router.reload({ only: [] });

                return false;
            },
            onNetworkError: () => {
                toasts.push({ tone: 'error', message: t('ui.errors.network') });

                return false;
            },
            onFinish: () => {
                if (!processing.value) {
                    return;
                }

                processing.value = false;
                void nextTick(() => document.querySelector<HTMLElement>('[data-dialog-confirm]')?.focus());
            },
        });
    }

    return { target, open, processing, restoreFocus, ask, confirm };
}
