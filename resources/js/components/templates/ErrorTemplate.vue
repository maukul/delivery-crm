<script setup lang="ts">
import { useTrans } from '../../lib/i18n';
import Button from '../ui/Button.vue';

withDefaults(
    defineProps<{
        status: number;
        title: string;
        /**
         * What happened.
         */
        description: string;
        /**
         * What to do next.
         */
        action: string;
        homeUrl: string;
        /**
         * Offer to reload the page, for an expired session.
         */
        canReload?: boolean;
    }>(),
    { canReload: false },
);

const { t } = useTrans();

function reload(): void {
    window.location.reload();
}
</script>

<template>
    <main id="content" class="grid min-h-screen place-items-center bg-page p-4 text-text">
        <div class="flex w-full max-w-(--layout-dialog-sm) flex-col items-start gap-3">
            <p class="text-caption text-text-muted">{{ t('ui.errors.code', { status }) }}</p>
            <h1 class="text-page-title">{{ title }}</h1>
            <p class="text-body">{{ description }}</p>
            <p class="text-body text-text-muted">{{ action }}</p>
            <div class="flex flex-wrap gap-2 pt-2">
                <Button v-if="canReload" variant="primary" icon="rotate-ccw" @click="reload">{{ t('ui.errors.reload') }}</Button>
                <Button :variant="canReload ? 'secondary' : 'primary'" icon="house" :href="homeUrl">{{ t('ui.errors.home') }}</Button>
            </div>
        </div>
    </main>
</template>
