<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ShipmentStatusBadge from '@/components/ShipmentStatusBadge.vue';
import { t } from '@/i18n';
import { formatDateTime, formatMoney } from '@/lib/format';
import { show } from '@/routes/shipments';
import type { ShipmentSummary } from '@/types';

defineProps<{
    shipments: ShipmentSummary[];
}>();
</script>

<template>
    <div class="overflow-hidden rounded-xl border">
        <table class="w-full text-left text-sm">
            <thead class="border-b bg-muted/50 text-muted-foreground">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">
                        {{ t('shipments.fields.recipient') }}
                    </th>
                    <th
                        scope="col"
                        class="hidden px-4 py-3 font-medium md:table-cell"
                    >
                        {{ t('shipments.fields.carrier') }}
                    </th>
                    <th scope="col" class="px-4 py-3 font-medium">
                        {{ t('shipments.fields.status') }}
                    </th>
                    <th
                        scope="col"
                        class="hidden px-4 py-3 text-right font-medium sm:table-cell"
                    >
                        {{ t('shipments.fields.price') }}
                    </th>
                    <th
                        scope="col"
                        class="hidden px-4 py-3 font-medium lg:table-cell"
                    >
                        {{ t('shipments.fields.createdAt') }}
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <tr
                    v-for="shipment in shipments"
                    :key="shipment.id"
                    class="relative hover:bg-muted/50"
                >
                    <td class="px-4 py-3">
                        <!-- The link covers the whole row. -->
                        <Link
                            :href="show(shipment.id)"
                            class="font-medium break-words after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:rounded-md focus-visible:after:ring-[3px] focus-visible:after:ring-ring focus-visible:after:ring-inset"
                        >
                            {{ shipment.recipient_name }}
                        </Link>
                        <p class="text-muted-foreground">
                            {{ shipment.recipient_city }}
                            <template v-if="shipment.reference">
                                · {{ shipment.reference }}
                            </template>
                        </p>
                    </td>
                    <td class="hidden px-4 py-3 md:table-cell">
                        {{ shipment.carrier }}
                    </td>
                    <td class="px-4 py-3">
                        <ShipmentStatusBadge :status="shipment.status" />
                    </td>
                    <td
                        class="hidden px-4 py-3 text-right tabular-nums sm:table-cell"
                    >
                        {{
                            shipment.price_cents === null
                                ? '—'
                                : formatMoney(shipment.price_cents)
                        }}
                    </td>
                    <td
                        class="hidden px-4 py-3 whitespace-nowrap text-muted-foreground lg:table-cell"
                    >
                        {{ formatDateTime(shipment.created_at) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
