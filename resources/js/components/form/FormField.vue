<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { useTrans } from '../../lib/i18n';
import Icon from '../ui/Icon.vue';
import { provideField } from './field';

const props = withDefaults(
    defineProps<{
        label: string;
        required?: boolean;
        hint?: string;
        /**
         * The message for the field, as the server or the page gives it.
         */
        error?: string;
        /**
         * The id of the control; generated when not given. Links from the error summary use it.
         */
        id?: string;
    }>(),
    { required: false, hint: undefined, error: undefined, id: undefined },
);

defineSlots<{
    default: () => unknown;
}>();

const { t } = useTrans();

const generatedId = useId();
const controlId = computed<string>(() => props.id ?? generatedId);
const hintId = computed<string>(() => `${controlId.value}-hint`);
const errorId = computed<string>(() => `${controlId.value}-error`);
const labelId = computed<string>(() => `${controlId.value}-label`);

const localError = ref<string | null>(null);

/**
 * The error of the server wins; an error found before sending shows until the value is fixed.
 */
const shownError = computed<string | null>(() => props.error || localError.value);

provideField({
    get id() {
        return controlId.value;
    },
    get labelId() {
        return labelId.value;
    },
    describedBy: computed(() => [props.hint ? hintId.value : null, shownError.value ? errorId.value : null].filter(Boolean).join(' ') || undefined),
    invalid: computed(() => Boolean(shownError.value)),
    required: computed(() => props.required),
    setLocalError: (message) => {
        localError.value = message;
    },
});
</script>

<template>
    <div class="flex flex-col gap-1">
        <label :id="labelId" :for="controlId" class="text-label break-words text-text">
            {{ label }}
            <template v-if="required">
                <span aria-hidden="true" class="text-error-text">*</span>
                <span class="sr-only">({{ t('ui.common.required') }})</span>
            </template>
        </label>
        <slot />
        <p v-if="hint" :id="hintId" class="text-small break-words text-text-muted">{{ hint }}</p>
        <p v-if="shownError" :id="errorId" class="flex items-start gap-1 text-small break-words text-error-text">
            <Icon name="circle-alert" class="mt-half" />
            <span>{{ shownError }}</span>
        </p>
    </div>
</template>
