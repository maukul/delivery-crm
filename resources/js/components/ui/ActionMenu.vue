<script setup lang="ts">
import { DropdownMenuContent, DropdownMenuItem, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuSeparator, DropdownMenuTrigger } from 'reka-ui';
import { useTrans } from '../../lib/i18n';
import Button from './Button.vue';
import Icon from './Icon.vue';
import type { IconName } from './icons';

export type ActionMenuItem = {
    key: string;
    label: string;
    icon?: IconName;
    /**
     * An irreversible action: shown in the error colour, last in the menu.
     */
    danger?: boolean;
    disabled?: boolean;
    /**
     * Draw a separator before this item.
     */
    separated?: boolean;
};

defineOptions({ inheritAttrs: false });

withDefaults(
    defineProps<{
        items: ActionMenuItem[];
        /**
         * Accessible name of the menu button; «More» by default.
         */
        label?: string;
        size?: 'default' | 'compact';
        /**
         * Open from the start, for the showcase.
         */
        defaultOpen?: boolean;
    }>(),
    { label: undefined, size: 'default', defaultOpen: false },
);

const emit = defineEmits<{ select: [key: string] }>();

const { t } = useTrans();
</script>

<template>
    <DropdownMenuRoot :default-open="defaultOpen" :modal="false">
        <DropdownMenuTrigger as-child>
            <Button v-bind="$attrs" variant="quiet" icon="ellipsis" :size="size" :label="label ?? t('ui.common.more')" />
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent
                align="end"
                :side-offset="4"
                class="z-30 min-w-(--layout-menu) rounded-md border border-border bg-surface-raised p-1 shadow-2"
            >
                <template v-for="item in items" :key="item.key">
                    <DropdownMenuSeparator v-if="item.separated" class="-mx-1 my-1 h-px bg-border" />
                    <DropdownMenuItem
                        :disabled="item.disabled"
                        :data-action="item.key"
                        class="focus-ring-inset flex h-8 cursor-default items-center gap-2 rounded-sm px-2 text-label outline-none select-none data-disabled:pointer-events-none data-disabled:text-text-disabled data-highlighted:bg-surface-hover active:bg-surface-active"
                        :class="item.danger ? 'text-error-text' : 'text-text'"
                        @select="emit('select', item.key)"
                    >
                        <Icon v-if="item.icon" :name="item.icon" />
                        <span>{{ item.label }}</span>
                    </DropdownMenuItem>
                </template>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
