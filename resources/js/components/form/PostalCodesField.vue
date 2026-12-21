<script setup lang="ts">
import { RadioGroupIndicator, RadioGroupItem, RadioGroupRoot } from 'reka-ui';
import { computed, nextTick, ref, watch } from 'vue';
import { useTrans } from '../../lib/i18n';
import Button from '../ui/Button.vue';
import Icon from '../ui/Icon.vue';
import { addPostalCode, markPrimary, removePostalCode, type PostalCodeRow } from './postal-codes';
import TextInput from './TextInput.vue';

const props = withDefaults(
    defineProps<{
        /**
         * The field key as the server names it; errors come as `<name>` for the list and
         * `<name>.<index>.code` for a code.
         */
        name: string;
        label: string;
        hint?: string;
        /**
         * The most codes the list takes; adding stops there.
         */
        max?: number;
        /**
         * Validation errors of the form.
         */
        errors?: Record<string, string | undefined>;
        disabled?: boolean;
    }>(),
    { hint: undefined, max: undefined, errors: () => ({}), disabled: false },
);

/**
 * The codes in the order they were added; when there are codes, exactly one of them is primary.
 */
const codes = defineModel<PostalCodeRow[]>({ default: () => [] });

const { t } = useTrans();

let nextKey = 0;
const keys = ref<number[]>(codes.value.map(() => nextKey++));

watch(
    () => codes.value.length,
    (length) => {
        if (keys.value.length !== length) {
            keys.value = codes.value.map(() => nextKey++);
        }
    },
);

const groupId = computed<string>(() => `field-${props.name}`);
const atLimit = computed<boolean>(() => props.max !== undefined && codes.value.length >= props.max);

const primary = computed<string>({
    get: () => String(codes.value.findIndex((row) => row.primary)),
    set: (index) => {
        codes.value = markPrimary(codes.value, Number(index));
    },
});

function codeId(index: number): string {
    return `field-${props.name}.${index}.code`;
}

function errorOf(index: number): string | undefined {
    return props.errors[`${props.name}.${index}.code`] ?? props.errors[`${props.name}.${index}`];
}

function update(index: number, code: string | null): void {
    codes.value = codes.value.map((row, position) => (position === index ? { ...row, code: code ?? '' } : row));
}

async function add(): Promise<void> {
    keys.value = [...keys.value, nextKey++];
    codes.value = addPostalCode(codes.value);

    await nextTick();
    document.getElementById(codeId(codes.value.length - 1))?.focus();
}

/**
 * Remove a code and move focus to the code that takes its place, or to the add button.
 */
async function remove(index: number): Promise<void> {
    keys.value = keys.value.filter((_, position) => position !== index);
    codes.value = removePostalCode(codes.value, index);

    await nextTick();
    const next = codes.value.length > 0 ? codeId(Math.min(index, codes.value.length - 1)) : `${groupId.value}-add`;
    document.getElementById(next)?.focus();
}
</script>

<template>
    <fieldset :id="groupId" tabindex="-1" class="focus-ring flex min-w-0 flex-col gap-2 rounded-sm" :aria-describedby="hint ? `${groupId}-hint` : undefined">
        <legend class="mb-1 text-label break-words text-text">{{ label }}</legend>
        <p v-if="hint" :id="`${groupId}-hint`" class="text-small break-words text-text-muted">{{ hint }}</p>
        <p v-if="codes.length === 0" class="text-small text-text-muted">{{ t('ui.postalCodes.empty') }}</p>
        <RadioGroupRoot v-else v-model="primary" :disabled="disabled" :aria-label="t('ui.postalCodes.primaryGroup', { label })" as-child>
            <ul class="flex flex-col gap-2">
                <li v-for="(row, index) in codes" :key="keys[index]" class="flex flex-col gap-1">
                    <div class="flex items-center gap-3">
                        <TextInput
                            :id="codeId(index)"
                            :model-value="row.code"
                            :disabled="disabled"
                            autocomplete="off"
                            class="mono"
                            :aria-label="t('ui.postalCodes.code', { number: index + 1 })"
                            :aria-invalid="errorOf(index) ? true : undefined"
                            :aria-describedby="errorOf(index) ? `${codeId(index)}-error` : undefined"
                            @update:model-value="update(index, $event)"
                        />
                        <div class="flex shrink-0 items-center gap-2">
                            <RadioGroupItem
                                :id="`${codeId(index)}-primary`"
                                :value="String(index)"
                                class="group focus-ring grid size-4 shrink-0 place-items-center rounded-full border border-border-field bg-surface hover:border-text-muted active:bg-surface-active data-disabled:cursor-not-allowed data-disabled:border-border data-disabled:bg-disabled data-[state=checked]:border-primary"
                            >
                                <RadioGroupIndicator class="block size-2 rounded-full bg-primary group-data-disabled:bg-text-disabled" />
                            </RadioGroupItem>
                            <label :for="`${codeId(index)}-primary`" class="text-body whitespace-nowrap text-text" :class="disabled ? 'text-text-disabled' : ''">
                                {{ t('ui.postalCodes.primary') }}
                            </label>
                        </div>
                        <Button
                            variant="quiet"
                            icon="trash-2"
                            :label="t('ui.postalCodes.remove', { number: index + 1 })"
                            :disabled="disabled"
                            @click="remove(index)"
                        />
                    </div>
                    <p v-if="errorOf(index)" :id="`${codeId(index)}-error`" class="flex items-start gap-1 text-small break-words text-error-text">
                        <Icon name="circle-alert" class="mt-half" />
                        <span>{{ errorOf(index) }}</span>
                    </p>
                </li>
            </ul>
        </RadioGroupRoot>
        <div class="flex flex-wrap items-center gap-3">
            <Button :id="`${groupId}-add`" icon="plus" :disabled="disabled || atLimit" @click="add">{{ t('ui.postalCodes.add') }}</Button>
            <span v-if="max !== undefined" class="text-small text-text-muted">{{ t('ui.stringList.count', { count: codes.length, max }) }}</span>
        </div>
        <p v-if="errors[name]" :id="`${groupId}-error`" class="flex items-start gap-1 text-small break-words text-error-text">
            <Icon name="circle-alert" class="mt-half" />
            <span>{{ errors[name] }}</span>
        </p>
    </fieldset>
</template>
