<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { useTrans } from '../../lib/i18n';
import type { SharedProps } from '../../types';

const { t } = useTrans();
const page = usePage<SharedProps>();
</script>

<template>
    <footer class="border-t border-border px-4 py-2 text-caption text-text-muted">
        {{ t('ui.shell.version', { version: page.props.app.version }) }}
    </footer>
</template>
