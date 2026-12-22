<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { useTrans } from '../../lib/i18n';
import Button from '../ui/Button.vue';
import Icon from '../ui/Icon.vue';
import TextInput from './TextInput.vue';

const props = withDefaults(
    defineProps<{
        /**
         * The field key as the server names it; errors come as `<name>` for the list and `<name>.<index>` for a line.
         */
        name: string;
        label: string;
        hint?: string;
        /**
         * The most lines the list takes; adding stops there.
         */
        max?: number;
        /**
         * Text of the add button; «Додати» by default.
         */
        addLabel?: string;
        /**
         * Validation errors of the form.
         */
        errors?: Record<string, string | undefined>;
        disabled?: boolean;
    }>(),
    { hint: undefined, max: undefined, addLabel: undefined, errors: () => ({}), disabled: false },
);

const lines = defineModel<string[]>({ default: () => [] });

const { t } = useTrans();

/**
 * Keys that stay with the lines when one is removed, so the inputs keep their text and focus.
 */
let nextKey = 0;
const keys = ref<number[]>(lines.value.map(() => nextKey++));

watch(
    () => lines.value.length,
    (length) => {
        if (keys.value.length !== length) {
            keys.value = lines.value.map(() => nextKey++);
        }
    },
);

const groupId = computed<string>(() => `field-${props.name}`);
const describedBy = computed<string | undefined>(
    () => [props.hint ? `${groupId.value}-hint` : null, props.errors[props.name] ? `${groupId.value}-error` : null].filter(Boolean).join(' ') || undefined,
);
const atLimit = computed<boolean>(() => props.max !== undefined && lines.value.length >= props.max);

function lineId(index: number): string {
    return `field-${props.name}.${index}`;
}

/**
 * Errors by line, taken from the form when it gives new ones, so that they stay with their lines when one is removed.
 */
const lineErrors = ref<(string | undefined)[]>([]);

watch(
    () => props.errors,
    () => {
        lineErrors.value = lines.value.map((_, index) => props.errors[`${props.name}.${index}`]);
    },
    { immediate: true, deep: true },
);

function errorOf(index: number): string | undefined {
    return lineErrors.value[index];
}

function update(index: number, text: string | null): void {
    lines.value = lines.value.map((line, position) => (position === index ? (text ?? '') : line));
}

async function add(): Promise<void> {
    keys.value = [...keys.value, nextKey++];
    lines.value = [...lines.value, ''];

    await nextTick();
    document.getElementById(lineId(lines.value.length - 1))?.focus();
}

/**
 * Remove a line and move focus to the line that takes its place, or to the add button.
 */
async function remove(index: number): Promise<void> {
    keys.value = keys.value.filter((_, position) => position !== index);
    lineErrors.value = lineErrors.value.filter((_, position) => position !== index);
    lines.value = lines.value.filter((_, position) => position !== index);

    await nextTick();
    const next = lines.value.length > 0 ? lineId(Math.min(index, lines.value.length - 1)) : `${groupId.value}-add`;
    document.getElementById(next)?.focus();
}
</script>

<template>
    <fieldset :id="groupId" tabindex="-1" class="focus-ring flex min-w-0 flex-col gap-2 rounded-sm" :aria-describedby="describedBy">
        <legend class="mb-1 text-label break-words text-text">{{ label }}</legend>
        <p v-if="hint" :id="`${groupId}-hint`" class="text-small break-words text-text-muted">{{ hint }}</p>
        <p v-if="lines.length === 0" class="text-small text-text-muted">{{ t('ui.stringList.empty') }}</p>
        <ul v-else role="list" class="flex flex-col gap-2">
            <li v-for="(line, index) in lines" :key="keys[index]" class="flex flex-col gap-1">
                <div class="flex items-center gap-2">
                    <TextInput
                        :id="lineId(index)"
                        :model-value="line"
                        :disabled="disabled"
                        :aria-label="t('ui.stringList.line', { label, number: index + 1 })"
                        :aria-invalid="errorOf(index) ? true : undefined"
                        :aria-describedby="errorOf(index) ? `${lineId(index)}-error` : undefined"
                        @update:model-value="update(index, $event)"
                    />
                    <Button
                        variant="quiet"
                        icon="trash-2"
                        :label="t('ui.stringList.remove', { number: index + 1 })"
                        :disabled="disabled"
                        @click="remove(index)"
                    />
                </div>
                <p v-if="errorOf(index)" :id="`${lineId(index)}-error`" class="flex items-start gap-1 text-small break-words text-error-text">
                    <Icon name="circle-alert" class="mt-half" />
                    <span>{{ errorOf(index) }}</span>
                </p>
            </li>
        </ul>
        <div class="flex flex-wrap items-center gap-3">
            <Button :id="`${groupId}-add`" icon="plus" :disabled="disabled || atLimit" @click="add">{{ addLabel ?? t('ui.stringList.add') }}</Button>
            <span v-if="max !== undefined" class="text-small text-text-muted">{{ t('ui.stringList.count', { count: lines.length, max }) }}</span>
        </div>
        <p v-if="errors[name]" :id="`${groupId}-error`" class="flex items-start gap-1 text-small break-words text-error-text">
            <Icon name="circle-alert" class="mt-half" />
            <span>{{ errors[name] }}</span>
        </p>
    </fieldset>
</template>
