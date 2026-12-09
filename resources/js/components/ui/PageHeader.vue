<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, useTemplateRef } from 'vue';
import ActionMenu, { type ActionMenuItem } from './ActionMenu.vue';
import Button from './Button.vue';
import type { IconName } from './icons';

export type PageAction = {
    key: string;
    label: string;
    icon?: IconName;
    /**
     * Address of a page to open; otherwise the action is reported with the `action` event.
     */
    href?: string;
    disabled?: boolean;
};

/**
 * More additional actions than this go into the action menu.
 */
const MAX_ACTION_BUTTONS = 2;

const props = withDefaults(
    defineProps<{
        title: string;
        primaryAction?: PageAction;
        actions?: PageAction[];
    }>(),
    { primaryAction: undefined, actions: () => [] },
);

const emit = defineEmits<{ action: [key: string] }>();

defineSlots<{
    /**
     * A status badge next to the title.
     */
    badge?: () => unknown;
}>();

const heading = useTemplateRef<HTMLHeadingElement>('heading');

const actionsInMenu = computed<boolean>(() => props.actions.length > MAX_ACTION_BUTTONS);

const menuItems = computed<ActionMenuItem[]>(() =>
    props.actions.map(({ key, label, icon, disabled }) => ({ key, label, icon, disabled })),
);

function selectFromMenu(key: string): void {
    const action = props.actions.find((candidate) => candidate.key === key);

    if (action?.href) {
        router.visit(action.href);

        return;
    }

    emit('action', key);
}

function press(action: PageAction): void {
    if (!action.href) {
        emit('action', action.key);
    }
}

defineExpose({
    /**
     * Move focus to the page title, after a visit to another page.
     */
    focusHeading: (): void => heading.value?.focus(),
});
</script>

<template>
    <header class="flex flex-wrap items-center gap-3">
        <div class="flex min-w-0 flex-1 items-center gap-3">
            <h1 ref="heading" tabindex="-1" class="min-w-0 text-page-title break-words text-text focus:outline-none">{{ title }}</h1>
            <slot name="badge" />
        </div>
        <div v-if="actions.length > 0 || primaryAction" class="flex items-center gap-2">
            <ActionMenu v-if="actionsInMenu" :items="menuItems" @select="selectFromMenu" />
            <template v-else>
                <Button
                    v-for="action in actions"
                    :key="action.key"
                    :icon="action.icon"
                    :href="action.href"
                    :disabled="action.disabled"
                    :data-action="action.key"
                    @click="press(action)"
                >
                    {{ action.label }}
                </Button>
            </template>
            <Button
                v-if="primaryAction"
                variant="primary"
                :icon="primaryAction.icon"
                :href="primaryAction.href"
                :disabled="primaryAction.disabled"
                :data-action="primaryAction.key"
                @click="press(primaryAction)"
            >
                {{ primaryAction.label }}
            </Button>
        </div>
    </header>
</template>
