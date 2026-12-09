<script setup lang="ts">
import { useTrans } from '../../lib/i18n';
import AppFooter from './AppFooter.vue';
import SkipLink from './SkipLink.vue';
import ToastRegion from './ToastRegion.vue';
import Topbar from './Topbar.vue';
import TopProgress from './TopProgress.vue';

defineSlots<{
    /**
     * The page.
     */
    default?: () => unknown;
}>();

const { t } = useTrans();
</script>

<template>
    <div class="relative grid h-dvh grid-cols-[auto_minmax(0,1fr)] grid-rows-[auto_minmax(0,1fr)] overflow-hidden bg-page text-text">
        <SkipLink />
        <Topbar class="col-span-full" />
        <nav :aria-label="t('ui.shell.mainMenu')" class="row-start-2 w-(--layout-sidebar) overflow-y-auto border-r border-border bg-surface p-2 max-lg:hidden" />
        <div class="col-start-2 row-start-2 grid min-h-0 min-w-0 grid-rows-[1fr_auto] overflow-auto max-lg:col-span-full max-lg:col-start-1">
            <main id="content" tabindex="-1" class="grid min-w-0 content-start gap-3 px-4 pt-3 pb-4 outline-none">
                <slot />
            </main>
            <AppFooter />
        </div>
        <ToastRegion />
        <TopProgress />
    </div>
</template>
