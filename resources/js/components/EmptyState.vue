<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';

defineProps<{
    icon: LucideIcon;
    title: string;
    description: string;
}>();
</script>

<template>
    <div
        class="flex flex-col items-center gap-3 rounded-xl border border-dashed px-6 py-12 text-center"
    >
        <component
            :is="icon"
            class="size-8 text-muted-foreground"
            aria-hidden="true"
        />
        <h2 class="font-medium">{{ title }}</h2>
        <p class="max-w-md text-sm text-muted-foreground">{{ description }}</p>
        <slot />
    </div>
</template>
