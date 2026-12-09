<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTrans } from '../../lib/i18n';
import Icon from './Icon.vue';
import type { IconName } from './icons';
import Tooltip from './Tooltip.vue';

defineOptions({ inheritAttrs: false });

const props = withDefaults(
    defineProps<{
        variant?: 'primary' | 'secondary' | 'quiet' | 'danger';
        size?: 'default' | 'compact';
        type?: 'button' | 'submit';
        /**
         * Address of a page: the button becomes a link that looks like a button.
         */
        href?: string;
        icon?: IconName;
        /**
         * Put the icon after the text, as for «Next».
         */
        iconEnd?: boolean;
        /**
         * Accessible name of a button that shows only its icon.
         */
        label?: string;
        disabled?: boolean;
        /**
         * The action is running: the button keeps its width and focus, shows the process text and ignores presses.
         */
        loading?: boolean;
        /**
         * Process text while loading, such as «Збереження…»; the generic loading text by default.
         */
        loadingText?: string;
    }>(),
    {
        variant: 'secondary',
        size: 'default',
        type: 'button',
        href: undefined,
        icon: undefined,
        iconEnd: false,
        label: undefined,
        disabled: false,
        loading: false,
        loadingText: undefined,
    },
);

const emit = defineEmits<{ click: [event: MouseEvent] }>();

const { t } = useTrans();

const iconOnly = computed<boolean>(() => props.label !== undefined);

/**
 * A link that cannot be followed now is a plain anchor without an address, marked unavailable.
 */
const inactiveLink = computed<boolean>(() => props.href !== undefined && (props.disabled || props.loading));

const element = computed(() => (props.href === undefined ? 'button' : inactiveLink.value ? 'a' : Link));

const variantClasses: Record<NonNullable<typeof props.variant>, string> = {
    primary: 'bg-primary text-text-on-primary hover:bg-primary-hover active:bg-primary-active',
    secondary: 'border border-border-field bg-secondary text-text hover:bg-secondary-hover active:bg-secondary-active',
    quiet: 'text-text hover:bg-surface-hover active:bg-surface-active',
    danger: 'bg-danger text-text-on-danger hover:bg-danger-hover active:bg-danger-active',
};

const classes = computed<string[]>(() => [
    variantClasses[props.variant],
    props.size === 'compact' ? 'h-6' : 'h-8',
    iconOnly.value ? (props.size === 'compact' ? 'w-6' : 'w-8') : props.size === 'compact' ? 'px-2' : 'px-3',
    props.loading ? 'cursor-progress' : '',
]);

function press(event: MouseEvent): void {
    const target = event.currentTarget as HTMLElement | null;

    if (props.loading || target?.getAttribute('aria-disabled') === 'true') {
        event.preventDefault();

        return;
    }

    emit('click', event);
}
</script>

<template>
    <Tooltip :text="label ?? ''" :disabled="!iconOnly">
        <component
            :is="element"
            v-bind="$attrs"
            :href="inactiveLink ? undefined : href"
            :type="href ? undefined : type"
            :disabled="href ? undefined : disabled"
            :aria-disabled="inactiveLink && disabled ? 'true' : undefined"
            :aria-busy="loading ? 'true' : undefined"
            :aria-label="label"
            class="focus-ring inline-grid shrink-0 select-none place-items-center rounded-sm text-label whitespace-nowrap disabled:cursor-not-allowed disabled:border-transparent disabled:bg-disabled disabled:text-text-disabled aria-disabled:cursor-not-allowed aria-disabled:border-transparent aria-disabled:bg-disabled aria-disabled:text-text-disabled"
            :class="classes"
            @click="press"
        >
            <span class="col-start-1 row-start-1 inline-flex items-center gap-2" :class="{ invisible: loading }">
                <Icon v-if="icon && !iconEnd" :name="icon" />
                <slot v-if="!iconOnly" />
                <Icon v-if="icon && iconEnd" :name="icon" />
            </span>
            <span v-if="loading" class="col-start-1 row-start-1 inline-flex items-center gap-2">
                <Icon name="loader-circle" class="animate-spin motion-reduce:[animation-duration:3s]" />
                <span v-if="!iconOnly">{{ loadingText ?? t('ui.common.loading') }}</span>
            </span>
        </component>
    </Tooltip>
</template>
