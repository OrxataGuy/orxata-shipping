<script setup lang="ts" generic="T extends string">
// The browser's own list: it works with the keyboard and on a phone without more code.
const value = defineModel<T>({ required: true });
</script>

<template>
    <select
        v-model="value"
        class="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm dark:bg-input/30 [&>option]:bg-background"
    >
        <slot />
    </select>
</template>
