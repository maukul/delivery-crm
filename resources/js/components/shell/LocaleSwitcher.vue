<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { DropdownMenuContent, DropdownMenuItemIndicator, DropdownMenuPortal, DropdownMenuRadioGroup, DropdownMenuRadioItem, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui';
import { nextTick } from 'vue';
import { useTrans } from '../../lib/i18n';
import { unsavedGuard } from '../../lib/unsaved-guard';
import type { Locale, SharedProps } from '../../types';
import Button from '../ui/Button.vue';
import Icon from '../ui/Icon.vue';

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
const page = usePage<SharedProps>();

/**
 * Send the choice; the server shows the same address in the new language and focus returns here.
 * A form with unsaved changes asks first; after «Close without saving» the page starts afresh, so it
 * shows the saved values rather than the discarded ones.
 */
async function choose(locale: string): Promise<void> {
    if (locale === page.props.locale) {
        return;
    }

    const discarding = unsavedGuard.hasUnsavedChanges();

    if (!(await unsavedGuard.confirmLeave())) {
        return;
    }

    router.put(
        page.props.app.localeUrl,
        { locale },
        {
            preserveScroll: true,
            ...(discarding ? { preserveState: false } : {}),
            onSuccess: () => {
                void nextTick(() => document.getElementById('locale-switcher')?.focus());
            },
        },
    );
}
</script>

<template>
    <DropdownMenuRoot :default-open="defaultOpen" :modal="false">
        <DropdownMenuTrigger as-child>
            <Button id="locale-switcher" variant="quiet" icon="languages" :label="t('ui.shell.language')" />
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent align="end" :side-offset="4" class="z-30 min-w-(--layout-menu) rounded-md border border-border bg-surface-raised p-1 shadow-2">
                <DropdownMenuRadioGroup :model-value="page.props.locale" @update:model-value="(value) => void choose(String(value))">
                    <DropdownMenuRadioItem
                        v-for="locale in page.props.locales"
                        :key="locale"
                        :value="locale"
                        :lang="locale"
                        class="focus-ring-inset flex h-8 cursor-default items-center gap-2 rounded-sm px-2 text-label text-text outline-none select-none data-highlighted:bg-surface-hover active:bg-surface-active"
                    >
                        <span class="inline-grid size-4 place-items-center">
                            <DropdownMenuItemIndicator>
                                <Icon name="check" />
                            </DropdownMenuItemIndicator>
                        </span>
                        <span>{{ t(`ui.locales.${locale as Locale}`) }}</span>
                    </DropdownMenuRadioItem>
                </DropdownMenuRadioGroup>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
