import { nextTick, ref } from 'vue';

/**
 * Text of the polite live region of the shell: screen readers read each new value.
 */
export const announcement = ref('');

/**
 * Have screen readers read the text, even when it equals the previous announcement.
 */
export async function announce(text: string): Promise<void> {
    announcement.value = '';

    await nextTick();

    announcement.value = text;
}
