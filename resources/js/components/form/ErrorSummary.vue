<script setup lang="ts">
import { nextTick, useId, useTemplateRef } from 'vue';
import { useTrans } from '../../lib/i18n';
import Icon from '../ui/Icon.vue';
import { REVEAL_FIELD_EVENT, type RevealFieldDetail } from './field';

export type FormError = {
    /**
     * The field key as the server names it, such as `name.en`.
     */
    field: string;
    /**
     * The id of the control to focus.
     */
    id: string;
    message: string;
};

defineProps<{
    errors: FormError[];
}>();

const { choice } = useTrans();

const titleId = useId();
const summary = useTemplateRef<HTMLElement>('summary');

/**
 * Open whatever hides the field, then move focus into it.
 */
async function goTo(error: FormError): Promise<void> {
    window.dispatchEvent(new CustomEvent<RevealFieldDetail>(REVEAL_FIELD_EVENT, { detail: { field: error.field } }));

    await nextTick();
    // A tab panel that has just opened settles its field a frame later.
    await nextFrame();

    document.getElementById(error.id)?.focus();
}

function nextFrame(): Promise<void> {
    return new Promise((resolve) => requestAnimationFrame(() => resolve()));
}

defineExpose({
    /**
     * Move focus to the summary, after a save was rejected.
     */
    focus: (): void => summary.value?.focus(),
});
</script>

<template>
    <section
        v-if="errors.length > 0"
        ref="summary"
        tabindex="-1"
        :aria-labelledby="titleId"
        class="focus-ring rounded-md border border-error-border bg-error-bg px-4 py-3 text-body text-text"
    >
        <h2 :id="titleId" class="flex items-center gap-2 text-label">
            <Icon name="circle-alert" class="text-error-text" />
            {{ choice('ui.form.errorSummary', errors.length) }}
        </h2>
        <ul class="mt-2 flex list-disc flex-col gap-1 ps-8">
            <li v-for="error in errors" :key="error.field">
                <a :href="`#${error.id}`" class="focus-ring rounded-xs break-words text-link underline underline-offset-2 hover:text-link-hover" @click.prevent="goTo(error)">
                    {{ error.message }}
                </a>
            </li>
        </ul>
    </section>
</template>
