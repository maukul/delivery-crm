import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createToastQueue, TOAST_DURATION_MS, type ToastTone } from './toasts';

function tones(queue: ReturnType<typeof createToastQueue>): ToastTone[] {
    return queue.visible.value.map((toast) => toast.tone);
}

describe('toast queue', () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('shows the newest message on top', () => {
        const queue = createToastQueue();

        queue.push({ tone: 'error', message: 'first' });
        queue.push({ tone: 'success', message: 'second' });

        expect(queue.visible.value.map((toast) => toast.message)).toEqual(['second', 'first']);
    });

    it('hides success and information after five seconds', () => {
        const queue = createToastQueue();

        queue.push({ tone: 'success', message: 'saved' });
        queue.push({ tone: 'info', message: 'note' });

        vi.advanceTimersByTime(TOAST_DURATION_MS - 1);
        expect(queue.visible.value).toHaveLength(2);

        vi.advanceTimersByTime(1);
        expect(queue.visible.value).toHaveLength(0);
    });

    it('keeps errors and warnings until they are closed', () => {
        const queue = createToastQueue();

        const error = queue.push({ tone: 'error', message: 'failed' });
        queue.push({ tone: 'warning', message: 'stale' });

        vi.advanceTimersByTime(60_000);
        expect(tones(queue)).toEqual(['warning', 'error']);

        queue.dismiss(error);
        expect(tones(queue)).toEqual(['warning']);
    });

    it('stops the countdown while the pointer or focus is on a message', () => {
        const queue = createToastQueue();
        const id = queue.push({ tone: 'success', message: 'saved' });

        vi.advanceTimersByTime(3000);
        queue.pause(id, 'hover');
        vi.advanceTimersByTime(10_000);
        expect(queue.visible.value).toHaveLength(1);

        queue.pause(id, 'focus');
        queue.resume(id, 'hover');
        vi.advanceTimersByTime(10_000);
        expect(queue.visible.value).toHaveLength(1);

        queue.resume(id, 'focus');
        vi.advanceTimersByTime(1999);
        expect(queue.visible.value).toHaveLength(1);

        vi.advanceTimersByTime(1);
        expect(queue.visible.value).toHaveLength(0);
    });

    it('lets a new message replace the oldest one that hides by itself', () => {
        const queue = createToastQueue();

        queue.push({ tone: 'success', message: 'oldest success' });
        queue.push({ tone: 'error', message: 'error' });
        queue.push({ tone: 'success', message: 'newer success' });

        // Visible, newest first: success, error, success. A fourth message arrives.
        queue.push({ tone: 'info', message: 'info' });

        expect(queue.visible.value.map((toast) => toast.message)).toEqual(['info', 'newer success', 'error']);
    });

    it('queues a message while three errors or warnings are shown', () => {
        const queue = createToastQueue();

        const first = queue.push({ tone: 'error', message: 'one' });
        queue.push({ tone: 'warning', message: 'two' });
        queue.push({ tone: 'error', message: 'three' });

        queue.push({ tone: 'success', message: 'waiting' });
        expect(tones(queue)).toEqual(['error', 'warning', 'error']);

        vi.advanceTimersByTime(TOAST_DURATION_MS * 2);
        queue.dismiss(first);

        expect(queue.visible.value.map((toast) => toast.message)).toEqual(['waiting', 'three', 'two']);

        vi.advanceTimersByTime(TOAST_DURATION_MS);
        expect(queue.visible.value.map((toast) => toast.message)).toEqual(['three', 'two']);
    });

    it('shows queued messages in the order they arrived', () => {
        const queue = createToastQueue();
        const ids = ['a', 'b', 'c'].map((message) => queue.push({ tone: 'error', message }));

        queue.push({ tone: 'warning', message: 'd' });
        queue.push({ tone: 'error', message: 'e' });

        queue.dismiss(ids[0]);
        queue.dismiss(ids[1]);

        expect(queue.visible.value.map((toast) => toast.message)).toEqual(['e', 'd', 'c']);
    });

    it('does not let a new message overtake the waiting ones', () => {
        const queue = createToastQueue();
        const ids = ['a', 'b', 'c'].map((message) => queue.push({ tone: 'error', message }));

        queue.push({ tone: 'success', message: 'first waiting' });
        queue.push({ tone: 'success', message: 'second waiting' });
        queue.dismiss(ids[0]);
        queue.push({ tone: 'info', message: 'newest' });

        expect(queue.visible.value.map((toast) => toast.message)).toEqual(['first waiting', 'c', 'b']);

        queue.dismiss(ids[1]);
        expect(queue.visible.value.map((toast) => toast.message)).toEqual(['second waiting', 'first waiting', 'c']);
    });

    it('closes a queued message before it is shown', () => {
        const queue = createToastQueue();
        const ids = ['a', 'b', 'c'].map((message) => queue.push({ tone: 'error', message }));
        const waiting = queue.push({ tone: 'info', message: 'waiting' });

        queue.dismiss(waiting);
        queue.dismiss(ids[0]);

        expect(queue.visible.value.map((toast) => toast.message)).toEqual(['c', 'b']);
    });

    it('ignores a message that is already closed', () => {
        const queue = createToastQueue();
        const id = queue.push({ tone: 'info', message: 'note' });

        queue.dismiss(id);
        queue.dismiss(id);
        queue.pause(id, 'hover');
        queue.resume(id, 'hover');

        expect(queue.visible.value).toEqual([]);
    });
});
