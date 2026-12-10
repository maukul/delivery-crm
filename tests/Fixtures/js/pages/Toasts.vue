<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import AdminPage from '../../../../resources/js/components/templates/AdminPage.vue';

defineProps<{
    title: string;
}>();

/**
 * Sets of messages a button asks the server for, as an action on the page would.
 */
const sets = ['success', 'info', 'warning,error'];

let sent = 0;

function send(tones: string): void {
    sent += 1;
    router.get('/admin/test/toasts', { tones, label: `late${sent}` }, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <AdminPage :title="title">
        <div class="flex gap-2">
            <button v-for="set in sets" :key="set" type="button" :data-send="set" @click="send(set)">{{ set }}</button>
        </div>
    </AdminPage>
</template>
