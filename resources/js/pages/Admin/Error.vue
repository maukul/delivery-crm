<script setup lang="ts">
defineProps<{
    status: number;
}>();
</script>

<template>
    <main>
        <h1>{{ status }}</h1>
    </main>
</template>
