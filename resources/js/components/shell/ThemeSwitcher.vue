<script setup lang="ts">
import { DropdownMenuContent, DropdownMenuItemIndicator, DropdownMenuPortal, DropdownMenuRadioGroup, DropdownMenuRadioItem, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui';
import { computed, ref } from 'vue';
import { useTrans } from '../../lib/i18n';
import { applyTheme, readThemeChoice, saveThemeChoice, type ThemeChoice } from '../../lib/theme';
import Button from '../ui/Button.vue';
import Icon from '../ui/Icon.vue';
import type { IconName } from '../ui/icons';

withDefaults(
    defineProps<{
        /**
         * Open from the start, for the showcase.
         */
        defaultOpen?: boolean;
    }>(),
    { defaultOpen: false },
);

const { t } = useTrans();

/**
 * With «Same as system» the stylesheet follows the operating system by itself, also when it changes.
 */
const choice = ref<ThemeChoice>(readThemeChoice());

const choices: Array<{ value: ThemeChoice; icon: IconName }> = [
    { value: 'light', icon: 'sun' },
    { value: 'dark', icon: 'moon' },
    { value: 'system', icon: 'monitor' },
];

const icon = computed<IconName>(() => choices.find((option) => option.value === choice.value)?.icon ?? 'monitor');

function choose(value: ThemeChoice): void {
    choice.value = value;
    saveThemeChoice(value);
    applyTheme(value);
}
</script>

<template>
    <DropdownMenuRoot :default-open="defaultOpen" :modal="false">
        <DropdownMenuTrigger as-child>
            <Button id="theme-switcher" variant="quiet" :icon="icon" :label="t('ui.theme.label')" />
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent align="end" :side-offset="4" class="z-30 min-w-(--layout-menu) rounded-md border border-border bg-surface-raised p-1 shadow-2">
                <DropdownMenuRadioGroup :model-value="choice" @update:model-value="(value) => choose(value as ThemeChoice)">
                    <DropdownMenuRadioItem
                        v-for="option in choices"
                        :key="option.value"
                        :value="option.value"
                        :data-theme-choice="option.value"
                        class="focus-ring-inset flex h-8 cursor-default items-center gap-2 rounded-sm px-2 text-label text-text outline-none select-none data-highlighted:bg-surface-hover active:bg-surface-active"
                    >
                        <Icon :name="option.icon" class="text-text-muted" />
                        <span class="flex-1">{{ t(`ui.theme.${option.value}`) }}</span>
                        <span class="inline-grid size-4 place-items-center">
                            <DropdownMenuItemIndicator>
                                <Icon name="check" />
                            </DropdownMenuItemIndicator>
                        </span>
                    </DropdownMenuRadioItem>
                </DropdownMenuRadioGroup>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
