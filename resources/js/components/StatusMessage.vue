<script setup lang="ts">
defineProps<{
    message?: string;
}>();
</script>

<template>
    <p
        v-if="message"
        role="status"
        class="text-sm font-medium text-green-700 dark:text-green-400"
    >
        {{ message }}
    </p>
</template>
