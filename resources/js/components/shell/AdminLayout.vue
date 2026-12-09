<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { FocusScope } from 'reka-ui';
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';
import { announce, announcement } from '../../lib/announcer';
import { useTrans } from '../../lib/i18n';
import { setSidebarCollapsed, sidebarCollapsed, useWideScreen } from '../../lib/sidebar';
import Button from '../ui/Button.vue';
import LocaleSwitcher from './LocaleSwitcher.vue';
import ThemeSwitcher from './ThemeSwitcher.vue';
import AppFooter from './AppFooter.vue';
import Sidebar from './Sidebar.vue';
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
const page = usePage();
const isWide = useWideScreen();

/**
 * Collapsing to icons applies only where the menu stands next to the content.
 */
const isCollapsed = computed(() => sidebarCollapsed.value && isWide.value);

/**
 * Below 1280 px the menu opens over the content, always in full.
 */
const isOverlayOpen = ref(false);
const isOverlay = computed(() => !isWide.value);
const isMenuShown = computed(() => (isOverlay.value ? isOverlayOpen.value : !isCollapsed.value));

function menuButton(): HTMLElement | null {
    return document.querySelector<HTMLElement>('[aria-controls="main-menu"]');
}

function openOverlay(): void {
    isOverlayOpen.value = true;

    void nextTick(() => document.querySelector<HTMLElement>('#main-menu a, #main-menu button')?.focus());
}

function closeOverlay(returnFocus: boolean): void {
    isOverlayOpen.value = false;

    if (returnFocus) {
        // Once the menu no longer holds focus inside itself.
        void nextTick(() => menuButton()?.focus());
    }
}

function toggleMenu(): void {
    if (!isOverlay.value) {
        setSidebarCollapsed(!sidebarCollapsed.value);
    } else if (isOverlayOpen.value) {
        closeOverlay(false);
    } else {
        openOverlay();
    }
}

function onMenuKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && isOverlay.value && isOverlayOpen.value) {
        event.stopPropagation();
        closeOverlay(true);
    }
}

function pathOf(url: string): string {
    return new URL(url, window.location.origin).pathname;
}

let shownComponent = page.component;
let shownPath = pathOf(page.url);

/**
 * After a visit to another page, focus moves to its title and screen readers read it.
 * A visit to the same address with another query (search, page, sort, language) keeps focus.
 */
const stopListening = router.on('navigate', (event) => {
    isOverlayOpen.value = false;

    const { component, url } = event.detail.page;
    const isAnotherPage = component !== shownComponent || pathOf(url) !== shownPath;

    shownComponent = component;
    shownPath = pathOf(url);

    if (!isAnotherPage) {
        return;
    }

    void nextTick(() => {
        const heading = document.querySelector<HTMLElement>('#content h1');

        heading?.focus();
        void announce(heading?.textContent ?? '');
    });
});

onBeforeUnmount(stopListening);
</script>

<template>
    <div class="relative grid h-dvh grid-cols-[auto_minmax(0,1fr)] grid-rows-[auto_minmax(0,1fr)] overflow-hidden bg-page text-text">
        <SkipLink />
        <Topbar class="col-span-full">
            <template #start>
                <Button
                    variant="quiet"
                    icon="menu"
                    :label="t('ui.shell.toggleMenu')"
                    aria-controls="main-menu"
                    :aria-expanded="isMenuShown ? 'true' : 'false'"
                    @click="toggleMenu"
                />
            </template>
            <template #end>
                <LocaleSwitcher />
                <ThemeSwitcher />
            </template>
        </Topbar>
        <div v-if="isOverlay && isOverlayOpen" aria-hidden="true" class="absolute inset-x-0 top-(--layout-topbar) bottom-0 z-15 bg-overlay" @click="closeOverlay(false)" />
        <nav
            id="main-menu"
            :aria-label="t('ui.shell.mainMenu')"
            class="row-start-2 overflow-y-auto overscroll-contain border-r border-border bg-surface p-2 max-lg:absolute max-lg:inset-y-0 max-lg:left-0 max-lg:z-20 max-lg:shadow-3"
            :class="[isCollapsed ? 'w-[calc(var(--layout-sidebar-collapsed)+1px)]' : 'w-(--layout-sidebar)', isOverlay && !isOverlayOpen ? 'hidden' : '']"
            @keydown="onMenuKeydown"
        >
            <FocusScope :trapped="isOverlay && isOverlayOpen" loop @mount-auto-focus.prevent @unmount-auto-focus.prevent>
                <Sidebar :collapsed="isCollapsed" />
            </FocusScope>
        </nav>
        <div class="col-start-2 row-start-2 grid min-h-0 min-w-0 grid-rows-[1fr_auto] overflow-auto max-lg:col-span-full max-lg:col-start-1">
            <main id="content" tabindex="-1" class="grid min-w-0 content-start gap-3 px-4 pt-3 pb-4 outline-none">
                <slot />
            </main>
            <AppFooter />
        </div>
        <div aria-live="polite" aria-atomic="true" class="sr-only">{{ announcement }}</div>
        <ToastRegion />
        <TopProgress />
    </div>
</template>
