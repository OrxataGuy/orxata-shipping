<script setup lang="ts">
import { AlertCircle } from '@lucide/vue';
import { Alert, AlertTitle } from '@/components/ui/alert';

// The server sends what the carrier refuses as an error called "carrier".
defineProps<{
    message?: string;
}>();
</script>

<template>
    <Alert v-if="message" variant="destructive">
        <AlertCircle aria-hidden="true" />
        <AlertTitle class="line-clamp-none">{{ message }}</AlertTitle>
    </Alert>
</template>
