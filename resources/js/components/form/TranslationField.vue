<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';
import Icon from '../ui/Icon.vue';
import Tabs, { type TabItem } from '../ui/Tabs.vue';
import { provideField, REVEAL_FIELD_EVENT, type RevealFieldDetail } from './field';
import TextArea from './TextArea.vue';
import TextInput from './TextInput.vue';

/**
 * Languages of content, always in this order.
 */
const LOCALES: Locale[] = ['uk', 'ru', 'en'];

/**
 * The length counter appears from this share of the maximum.
 */
const COUNTER_FROM = 0.8;

const props = withDefaults(
    defineProps<{
        /**
         * The field key as the server names it; errors come as `<name>.<locale>`.
         */
        name: string;
        label: string;
        hint?: string;
        /**
         * Languages that must be filled.
         */
        required?: Locale[];
        maxLength?: number;
        multiline?: boolean;
        /**
         * Validation errors of the form; the marks stay until the form is sent again.
         */
        errors?: Record<string, string | undefined>;
    }>(),
    { hint: undefined, required: () => ['uk'], maxLength: undefined, multiline: false, errors: () => ({}) },
);

/**
 * One value per language; an emptied language is sent as an empty text, so the server removes it.
 */
const value = defineModel<Partial<Record<Locale, string | null>>>({ default: () => ({}) });

const { t } = useTrans();

const active = ref<Locale>('uk');

function inputId(locale: Locale): string {
    return `field-${props.name}-${locale}`;
}

function errorOf(locale: Locale): string | undefined {
    return props.errors[`${props.name}.${locale}`];
}

function isFilled(locale: Locale): boolean {
    return (value.value[locale] ?? '').trim() !== '';
}

const tabs = computed<TabItem[]>(() => LOCALES.map((locale) => ({ value: locale, label: locale, error: Boolean(errorOf(locale)) })));

const filledCount = computed<number>(() => LOCALES.filter(isFilled).length);

const activeText = computed<string>({
    get: () => value.value[active.value] ?? '',
    set: (text) => {
        value.value = { ...value.value, [active.value]: text };
    },
});

const length = computed<number>(() => [...activeText.value].length);
const showCounter = computed<boolean>(() => props.maxLength !== undefined && length.value >= props.maxLength * COUNTER_FROM);
const overLimit = computed<boolean>(() => props.maxLength !== undefined && length.value > props.maxLength);

const hintId = computed<string>(() => `field-${props.name}-hint`);
const errorId = computed<string>(() => `${inputId(active.value)}-error`);
const counterId = computed<string>(() => `${inputId(active.value)}-counter`);

provideField({
    get id() {
        return inputId(active.value);
    },
    get labelId() {
        return `field-${props.name}-label`;
    },
    describedBy: computed(
        () =>
            [props.hint ? hintId.value : null, errorOf(active.value) ? errorId.value : null, showCounter.value ? counterId.value : null]
                .filter(Boolean)
                .join(' ') || undefined,
    ),
    invalid: computed(() => Boolean(errorOf(active.value)) || overLimit.value),
    required: computed(() => props.required.includes(active.value)),
    setLocalError: () => undefined,
});

/**
 * After a rejected save, open the first language with an error in this field. The form replaces its
 * errors object on every response, so even the same errors a second time open that language again.
 */
watch(
    () => props.errors,
    () => {
        const firstWithError = LOCALES.find((locale) => errorOf(locale));

        if (firstWithError) {
            active.value = firstWithError;
        }
    },
    { immediate: true },
);

function reveal(event: Event): void {
    const { field } = (event as CustomEvent<RevealFieldDetail>).detail;
    const locale = LOCALES.find((candidate) => field === `${props.name}.${candidate}`);

    if (locale) {
        active.value = locale;
    }
}

onMounted(() => window.addEventListener(REVEAL_FIELD_EVENT, reveal));
onBeforeUnmount(() => window.removeEventListener(REVEAL_FIELD_EVENT, reveal));
</script>

<template>
    <div class="flex min-w-0 flex-col gap-1">
        <label :id="`field-${name}-label`" :for="inputId(active)" class="text-label break-words text-text">{{ label }}</label>
        <Tabs v-model="active" :tabs="tabs" :label="label" :panel-focusable="false">
            <template #marks="{ tab }">
                <template v-if="required.includes(tab.value as Locale)">
                    <span aria-hidden="true" class="text-error-text">*</span>
                    <span class="sr-only">({{ t('ui.common.required') }})</span>
                </template>
                <template v-if="!tab.error">
                    <Icon
                        :name="isFilled(tab.value as Locale) ? 'circle-check' : 'circle-dashed'"
                        :class="isFilled(tab.value as Locale) ? 'text-success-text' : 'text-text-muted'"
                    />
                    <span class="sr-only">{{ t(isFilled(tab.value as Locale) ? 'ui.translations.filled' : 'ui.translations.empty') }}</span>
                </template>
            </template>
            <template #panel="{ tab }">
                <div class="flex flex-col gap-1" :lang="tab.value">
                    <TextArea v-if="multiline" v-model="activeText" />
                    <TextInput v-else v-model="activeText" />
                    <p v-if="hint" :id="hintId" class="text-small break-words text-text-muted">{{ hint }}</p>
                    <p v-if="errorOf(active)" :id="errorId" class="flex items-start gap-1 text-small break-words text-error-text">
                        <Icon name="circle-alert" class="mt-half" />
                        <span>{{ errorOf(active) }}</span>
                    </p>
                    <div class="flex items-start justify-between gap-3 text-small text-text-muted">
                        <span>{{ t('ui.translations.filledCount', { filled: filledCount, total: LOCALES.length }) }}</span>
                        <span
                            v-if="showCounter"
                            :id="counterId"
                            aria-live="polite"
                            class="inline-flex items-center gap-1 tabular-nums"
                            :class="overLimit ? 'text-error-text' : ''"
                        >
                            <Icon v-if="overLimit" name="circle-alert" />
                            {{ length }} / {{ maxLength }}
                        </span>
                    </div>
                </div>
            </template>
        </Tabs>
    </div>
</template>
