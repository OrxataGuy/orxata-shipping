<script setup lang="ts">
import {
    Ban,
    CircleCheck,
    CircleHelp,
    CircleX,
    Hand,
    Package,
    Truck,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { t } from '@/i18n';
import type { ShipmentStatus } from '@/types';

defineProps<{
    status: ShipmentStatus;
}>();

// Each status has its own icon and text, so it never depends only on the colour.
const styles: Record<ShipmentStatus, { icon: LucideIcon; class: string }> = {
    unconfirmed: {
        icon: CircleHelp,
        class: 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    },
    created: {
        icon: Package,
        class: 'bg-neutral-100 text-neutral-800 dark:bg-neutral-800 dark:text-neutral-100',
    },
    picked_up: {
        icon: Hand,
        class: 'bg-violet-100 text-violet-900 dark:bg-violet-950 dark:text-violet-200',
    },
    in_transit: {
        icon: Truck,
        class: 'bg-blue-100 text-blue-900 dark:bg-blue-950 dark:text-blue-200',
    },
    delivered: {
        icon: CircleCheck,
        class: 'bg-green-100 text-green-900 dark:bg-green-950 dark:text-green-200',
    },
    cancelled: {
        icon: Ban,
        class: 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300',
    },
    failed: {
        icon: CircleX,
        class: 'bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-200',
    },
};
</script>

<template>
    <Badge class="border-transparent" :class="styles[status].class">
        <component :is="styles[status].icon" aria-hidden="true" />
        {{ t(`shipments.status.${status}`) }}
    </Badge>
</template>
