<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui';
import { reactive, ref, watch } from 'vue';
import type { MenuGroup, MenuItem, SharedProps } from '../../types';
import Icon from '../ui/Icon.vue';
import Tooltip from '../ui/Tooltip.vue';

const props = withDefaults(
    defineProps<{
        /**
         * Icons only: names in tooltips, group items in a flyout list.
         */
        collapsed?: boolean;
    }>(),
    { collapsed: false },
);

const page = usePage<SharedProps>();

/**
 * Groups the staff member opened. A group with the active item opens by itself and stays open.
 */
const open = reactive<Record<string, boolean>>({});

watch(
    () => page.props.menu,
    (menu) => {
        for (const section of menu) {
            for (const entry of section.entries) {
                if (entry.type === 'group' && entry.expanded) {
                    open[entry.key] = true;
                }
            }
        }
    },
    { immediate: true },
);

function toggle(key: string): void {
    open[key] = !open[key];
}

/**
 * The flyout of a group in the collapsed menu. Pointer and focus open it without moving
 * focus; Enter, Space, a click or the arrow key then move focus into its items.
 */
type FlyoutReason = 'hover' | 'focus' | 'keyboard';

const flyout = ref<{ key: string; reason: FlyoutReason } | null>(null);
const flyoutContent = ref<HTMLElement | null>(null);

/**
 * A press on the trigger of a flyout that is already open keeps it open instead of closing it.
 */
let keepOpen = false;
let closedAt = 0;
let closeTimer: ReturnType<typeof setTimeout> | undefined;

function openFlyout(key: string, reason: FlyoutReason): void {
    clearTimeout(closeTimer);

    if (flyout.value?.key !== key) {
        flyout.value = { key, reason };
    }
}

function closeFlyout(): void {
    clearTimeout(closeTimer);
    flyout.value = null;
    closedAt = Date.now();
}

function onOpenChange(key: string, isOpen: boolean): void {
    if (isOpen) {
        openFlyout(key, flyout.value?.reason ?? 'keyboard');

        return;
    }

    if (keepOpen) {
        keepOpen = false;

        return;
    }

    closeFlyout();
}

function onTriggerFocus(key: string): void {
    // Focus comes back to the trigger when the flyout closes: that must not open it again.
    if (Date.now() - closedAt > 100) {
        openFlyout(key, 'focus');
    }
}

function onTriggerBlur(event: FocusEvent): void {
    const next = event.relatedTarget as Node | null;

    if (flyout.value?.reason === 'focus' && !flyoutContent.value?.contains(next)) {
        closeFlyout();
    }
}

/**
 * Enter, Space, the down arrow or a click on an open flyout move focus to its first item.
 */
function promote(key: string): void {
    if (flyout.value?.key !== key || flyout.value.reason === 'keyboard') {
        return;
    }

    keepOpen = true;
    flyout.value = { key, reason: 'keyboard' };

    // After the menu handled the same key or press, which runs in a later listener of this event.
    setTimeout(() => {
        keepOpen = false;
        flyoutContent.value?.querySelector<HTMLElement>('[role="menuitem"]')?.focus();
    });
}

function onTriggerKeydown(key: string, event: KeyboardEvent): void {
    if (['Enter', ' ', 'ArrowDown'].includes(event.key)) {
        promote(key);
    }
}

function scheduleClose(): void {
    if (flyout.value?.reason !== 'hover') {
        return;
    }

    clearTimeout(closeTimer);
    closeTimer = setTimeout(closeFlyout, 150);
}

function onAutoFocus(event: Event): void {
    if (flyout.value?.reason !== 'keyboard') {
        event.preventDefault();
    }
}

function setFlyoutContent(element: unknown): void {
    const node = (element as { $el?: unknown } | null)?.$el ?? element;

    flyoutContent.value = node instanceof HTMLElement ? node : null;
}

const entryClass =
    'focus-ring-inset flex h-8 w-full cursor-pointer items-center gap-2 rounded-sm px-2 text-left text-label text-text no-underline hover:bg-surface-hover active:bg-surface-active';

function itemClass(item: MenuItem): string[] {
    return [entryClass, item.active ? 'bg-nav-active text-nav-active-text shadow-[inset_var(--border-strong)_0_0_currentColor] hover:bg-nav-active' : ''];
}

function labelClass(): string {
    return props.collapsed ? 'sr-only' : 'min-w-0 flex-1 truncate';
}

function groupIsOpen(group: MenuGroup): boolean {
    return Boolean(open[group.key]);
}
</script>

<template>
    <div class="flex flex-col" :class="collapsed ? 'gap-0' : 'gap-3'">
        <div v-for="(section, index) in page.props.menu" :key="section.key" role="group" :aria-labelledby="`menu-section-${section.key}`">
            <div v-if="collapsed" :id="`menu-section-${section.key}`" class="sr-only">{{ section.label }}</div>
            <div v-else :id="`menu-section-${section.key}`" class="h-6 truncate px-2 py-1 text-caption text-text-muted">{{ section.label }}</div>
            <div v-if="collapsed && index > 0" aria-hidden="true" class="mx-1 my-2 h-px bg-border" />
            <template v-for="entry in section.entries" :key="entry.key">
                <Tooltip v-if="entry.type === 'item'" :text="entry.label" side="right" :disabled="!collapsed">
                    <Link :href="entry.url" :class="itemClass(entry)" :aria-current="entry.active ? 'page' : undefined">
                        <Icon :name="entry.icon" :class="entry.active ? '' : 'text-text-muted'" />
                        <span :class="labelClass()">{{ entry.label }}</span>
                    </Link>
                </Tooltip>
                <DropdownMenuRoot
                    v-else-if="collapsed"
                    :open="flyout?.key === entry.key"
                    :modal="false"
                    @update:open="(isOpen) => onOpenChange(entry.key, isOpen)"
                >
                    <DropdownMenuTrigger as-child>
                        <button
                            type="button"
                            :class="[entryClass, entry.active ? 'bg-nav-active text-nav-active-text hover:bg-nav-active' : '']"
                            :data-menu-group="entry.key"
                            @pointerenter="openFlyout(entry.key, 'hover')"
                            @pointerleave="scheduleClose"
                            @pointerdown.capture="promote(entry.key)"
                            @focus="onTriggerFocus(entry.key)"
                            @blur="onTriggerBlur"
                            @keydown.capture="(event) => onTriggerKeydown(entry.key, event)"
                        >
                            <Icon :name="entry.icon" :class="entry.active ? '' : 'text-text-muted'" />
                            <span class="sr-only">{{ entry.label }}</span>
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuPortal>
                        <DropdownMenuContent
                            :ref="setFlyoutContent"
                            side="right"
                            align="start"
                            :side-offset="4"
                            class="z-30 min-w-(--layout-menu) rounded-md border border-border bg-surface-raised p-1 shadow-2"
                            @open-auto-focus="onAutoFocus"
                            @pointerenter="openFlyout(entry.key, flyout?.reason ?? 'hover')"
                            @pointerleave="scheduleClose"
                        >
                            <DropdownMenuLabel class="truncate px-2 py-1 text-caption text-text-muted">{{ entry.label }}</DropdownMenuLabel>
                            <DropdownMenuItem v-for="item in entry.items" :key="item.key" as-child>
                                <Link
                                    :href="item.url"
                                    :aria-current="item.active ? 'page' : undefined"
                                    class="focus-ring-inset flex h-8 cursor-pointer items-center gap-2 rounded-sm px-2 text-label text-text no-underline outline-none data-highlighted:bg-surface-hover"
                                    :class="item.active ? 'bg-nav-active text-nav-active-text' : ''"
                                >
                                    <Icon :name="item.icon" :class="item.active ? '' : 'text-text-muted'" />
                                    <span class="min-w-0 flex-1 truncate">{{ item.label }}</span>
                                </Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenuPortal>
                </DropdownMenuRoot>
                <template v-else>
                    <button
                        type="button"
                        :class="[entryClass, entry.active ? 'text-nav-active-text' : '']"
                        :aria-expanded="groupIsOpen(entry) ? 'true' : 'false'"
                        :aria-controls="`menu-group-${entry.key}`"
                        @click="toggle(entry.key)"
                    >
                        <Icon :name="entry.icon" :class="entry.active ? '' : 'text-text-muted'" />
                        <span class="min-w-0 flex-1 truncate">{{ entry.label }}</span>
                        <Icon name="chevron-down" class="text-text-muted transition-transform motion-reduce:transition-none" :class="groupIsOpen(entry) ? 'rotate-180' : ''" />
                    </button>
                    <div v-show="groupIsOpen(entry)" :id="`menu-group-${entry.key}`" class="pl-4">
                        <Link v-for="item in entry.items" :key="item.key" :href="item.url" :class="itemClass(item)" :aria-current="item.active ? 'page' : undefined">
                            <Icon :name="item.icon" :class="item.active ? '' : 'text-text-muted'" />
                            <span class="min-w-0 flex-1 truncate">{{ item.label }}</span>
                        </Link>
                    </div>
                </template>
            </template>
        </div>
    </div>
</template>
