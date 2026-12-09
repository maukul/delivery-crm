import { shallowRef, type ShallowRef } from 'vue';

export type ToastTone = 'success' | 'info' | 'warning' | 'error';

export type ToastMessage = {
    tone: ToastTone;
    message: string;
};

export type Toast = ToastMessage & {
    id: number;
};

/**
 * Why a countdown is stopped: the pointer is over the message, or focus is inside it.
 */
export type PauseReason = 'hover' | 'focus';

/**
 * Success and information hide after this time; errors and warnings stay until closed.
 */
export const TOAST_DURATION_MS = 5000;

/**
 * At most this many messages are visible at once.
 */
export const MAX_VISIBLE_TOASTS = 3;

type Countdown = {
    remaining: number;
    startedAt: number | null;
    timer: ReturnType<typeof setTimeout> | undefined;
    pausedBy: Set<PauseReason>;
};

export type ToastQueue = {
    /**
     * Visible messages, newest first.
     */
    visible: Readonly<ShallowRef<readonly Toast[]>>;
    push: (message: ToastMessage) => number;
    dismiss: (id: number) => void;
    pause: (id: number, reason: PauseReason) => void;
    resume: (id: number, reason: PauseReason) => void;
    clear: () => void;
};

function hidesByItself(toast: ToastMessage): boolean {
    return toast.tone === 'success' || toast.tone === 'info';
}

/**
 * Messages about the result of an action and their timers.
 *
 * A new message goes on top. When three are visible it replaces the oldest one that hides by
 * itself; when all three are errors or warnings, or others are already waiting, it waits and
 * appears in turn as soon as one is closed.
 */
export function createToastQueue(): ToastQueue {
    const visible = shallowRef<readonly Toast[]>([]);
    const waiting: Toast[] = [];
    const countdowns = new Map<number, Countdown>();
    let nextId = 1;

    function startCountdown(id: number, countdown: Countdown): void {
        countdown.startedAt = Date.now();
        countdown.timer = setTimeout(() => dismiss(id), countdown.remaining);
    }

    function show(toast: Toast): void {
        visible.value = [toast, ...visible.value];

        if (hidesByItself(toast)) {
            const countdown: Countdown = { remaining: TOAST_DURATION_MS, startedAt: null, timer: undefined, pausedBy: new Set() };

            countdowns.set(toast.id, countdown);
            startCountdown(toast.id, countdown);
        }
    }

    function forget(id: number): void {
        clearTimeout(countdowns.get(id)?.timer);
        countdowns.delete(id);
    }

    function push(message: ToastMessage): number {
        const toast: Toast = { ...message, id: nextId++ };

        if (visible.value.length < MAX_VISIBLE_TOASTS) {
            show(toast);

            return toast.id;
        }

        const oldestReplaceable = [...visible.value].reverse().find(hidesByItself);

        // Messages already waiting go first, so a new one never overtakes them.
        if (oldestReplaceable === undefined || waiting.length > 0) {
            waiting.push(toast);

            return toast.id;
        }

        forget(oldestReplaceable.id);
        visible.value = visible.value.filter((candidate) => candidate.id !== oldestReplaceable.id);
        show(toast);

        return toast.id;
    }

    function dismiss(id: number): void {
        const waitingIndex = waiting.findIndex((toast) => toast.id === id);

        if (waitingIndex >= 0) {
            waiting.splice(waitingIndex, 1);

            return;
        }

        if (!visible.value.some((toast) => toast.id === id)) {
            return;
        }

        forget(id);
        visible.value = visible.value.filter((toast) => toast.id !== id);

        while (visible.value.length < MAX_VISIBLE_TOASTS && waiting.length > 0) {
            show(waiting.shift() as Toast);
        }
    }

    function pause(id: number, reason: PauseReason): void {
        const countdown = countdowns.get(id);

        if (countdown === undefined) {
            return;
        }

        if (countdown.pausedBy.size === 0 && countdown.startedAt !== null) {
            clearTimeout(countdown.timer);
            countdown.remaining -= Date.now() - countdown.startedAt;
            countdown.startedAt = null;
        }

        countdown.pausedBy.add(reason);
    }

    function resume(id: number, reason: PauseReason): void {
        const countdown = countdowns.get(id);

        if (countdown === undefined || !countdown.pausedBy.delete(reason) || countdown.pausedBy.size > 0) {
            return;
        }

        startCountdown(id, countdown);
    }

    function clear(): void {
        countdowns.forEach((countdown) => clearTimeout(countdown.timer));
        countdowns.clear();
        waiting.length = 0;
        visible.value = [];
    }

    return { visible, push, dismiss, pause, resume, clear };
}

/**
 * The queue of the admin interface; it outlives page visits, so errors and waiting messages stay.
 */
export const toasts = createToastQueue();
