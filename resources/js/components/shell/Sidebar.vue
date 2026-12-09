<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';
import type { MenuItem, SharedProps } from '../../types';
import Icon from '../ui/Icon.vue';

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

const entryClass =
    'focus-ring-inset flex h-8 w-full cursor-pointer items-center gap-2 rounded-sm px-2 text-left text-label text-text no-underline hover:bg-surface-hover active:bg-surface-active';

function itemClass(item: MenuItem): string[] {
    return [entryClass, item.active ? 'bg-nav-active text-nav-active-text shadow-[inset_var(--border-strong)_0_0_currentColor] hover:bg-nav-active' : ''];
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <div v-for="section in page.props.menu" :key="section.key" role="group" :aria-labelledby="`menu-section-${section.key}`">
            <div :id="`menu-section-${section.key}`" class="h-6 truncate px-2 py-1 text-caption text-text-muted">{{ section.label }}</div>
            <template v-for="entry in section.entries" :key="entry.key">
                <Link v-if="entry.type === 'item'" :href="entry.url" :class="itemClass(entry)" :aria-current="entry.active ? 'page' : undefined">
                    <Icon :name="entry.icon" :class="entry.active ? '' : 'text-text-muted'" />
                    <span class="min-w-0 flex-1 truncate">{{ entry.label }}</span>
                </Link>
                <template v-else>
                    <button
                        type="button"
                        :class="entryClass"
                        :aria-expanded="open[entry.key] ? 'true' : 'false'"
                        :aria-controls="`menu-group-${entry.key}`"
                        @click="toggle(entry.key)"
                    >
                        <Icon :name="entry.icon" class="text-text-muted" />
                        <span class="min-w-0 flex-1 truncate">{{ entry.label }}</span>
                        <Icon name="chevron-down" class="text-text-muted transition-transform motion-reduce:transition-none" :class="open[entry.key] ? 'rotate-180' : ''" />
                    </button>
                    <div v-show="open[entry.key]" :id="`menu-group-${entry.key}`" class="pl-4">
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
