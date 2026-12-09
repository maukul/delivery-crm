import ToastRegion from '../../resources/js/components/shell/ToastRegion.vue';
import { createToastQueue, type ToastMessage } from '../../resources/js/lib/toasts';

/**
 * Render messages in a region of their own, with countdowns stopped so they stay on screen.
 */
export function toastRegion(messages: ToastMessage[]) {
    return () => ({
        components: { ToastRegion },
        setup: () => {
            const queue = createToastQueue();

            messages.forEach((message) => queue.pause(queue.push(message), 'hover'));

            return { queue };
        },
        template: '<ToastRegion :queue="queue" />',
    });
}
