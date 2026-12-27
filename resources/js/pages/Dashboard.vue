<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { PackagePlus, Plug, Plus } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import ShipmentStatusBadge from '@/components/ShipmentStatusBadge.vue';
import ShipmentTable from '@/components/ShipmentTable.vue';
import { Button } from '@/components/ui/button';
import { t } from '@/i18n';
import { dashboard } from '@/routes';
import { index as carriersIndex } from '@/routes/carriers';
import { create, index } from '@/routes/shipments';
import type { ShipmentStatus, ShipmentSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.dashboard'), href: dashboard() }],
    },
});

defineProps<{
    activeCarriers: number;
    counts: { status: ShipmentStatus; total: number }[];
    latest: ShipmentSummary[];
}>();
</script>

<template>
    <Head :title="t('nav.dashboard')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader :title="t('nav.dashboard')">
            <Button v-if="activeCarriers > 0" as-child>
                <Link :href="create()">
                    <Plus aria-hidden="true" />
                    {{ t('shipments.create.title') }}
                </Link>
            </Button>
        </PageHeader>

        <EmptyState
            v-if="activeCarriers === 0"
            :icon="Plug"
            :title="t('dashboard.noCarriers')"
            :description="t('dashboard.noCarriersText')"
        >
            <Button as-child>
                <Link :href="carriersIndex()">{{
                    t('carriers.goActivate')
                }}</Link>
            </Button>
        </EmptyState>

        <template v-if="latest.length > 0">
            <section aria-labelledby="counts-title">
                <h2 id="counts-title" class="sr-only">
                    {{ t('dashboard.counts') }}
                </h2>
                <dl
                    class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6"
                >
                    <div
                        v-for="count in counts"
                        :key="count.status"
                        class="flex flex-col gap-3 rounded-xl border p-4"
                    >
                        <dt><ShipmentStatusBadge :status="count.status" /></dt>
                        <dd class="text-3xl font-semibold tabular-nums">
                            {{ count.total }}
                        </dd>
                    </div>
                </dl>
            </section>

            <section aria-labelledby="latest-title" class="space-y-3">
                <div class="flex items-center justify-between gap-4">
                    <h2 id="latest-title" class="font-medium">
                        {{ t('dashboard.latest') }}
                    </h2>
                    <Button variant="ghost" size="sm" as-child>
                        <Link :href="index()">{{ t('dashboard.seeAll') }}</Link>
                    </Button>
                </div>
                <ShipmentTable :shipments="latest" />
            </section>
        </template>

        <EmptyState
            v-else-if="activeCarriers > 0"
            :icon="PackagePlus"
            :title="t('shipments.index.empty')"
            :description="t('shipments.index.emptyText')"
        >
            <Button as-child>
                <Link :href="create()">{{ t('shipments.create.title') }}</Link>
            </Button>
        </EmptyState>
    </div>
</template>
