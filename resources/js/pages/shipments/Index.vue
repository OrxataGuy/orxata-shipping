<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { PackagePlus, Plus } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import ShipmentTable from '@/components/ShipmentTable.vue';
import { Button } from '@/components/ui/button';
import { t } from '@/i18n';
import { create, index } from '@/routes/shipments';
import type { ShipmentSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.shipments'), href: index() }],
    },
});

defineProps<{
    shipments: ShipmentSummary[];
    previousPage: string | null;
    nextPage: string | null;
}>();
</script>

<template>
    <Head :title="t('nav.shipments')" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader :title="t('nav.shipments')">
            <Button as-child>
                <Link :href="create()">
                    <Plus aria-hidden="true" />
                    {{ t('shipments.create.title') }}
                </Link>
            </Button>
        </PageHeader>

        <ShipmentTable v-if="shipments.length > 0" :shipments="shipments" />
        <EmptyState
            v-else
            :icon="PackagePlus"
            :title="t('shipments.index.empty')"
            :description="t('shipments.index.emptyText')"
        />

        <nav
            v-if="previousPage || nextPage"
            :aria-label="t('shipments.index.pages')"
            class="flex justify-between gap-4"
        >
            <Button v-if="previousPage" variant="outline" as-child>
                <Link :href="previousPage">{{
                    t('shipments.index.newer')
                }}</Link>
            </Button>
            <Button v-if="nextPage" variant="outline" class="ml-auto" as-child>
                <Link :href="nextPage">{{ t('shipments.index.older') }}</Link>
            </Button>
        </nav>
    </div>
</template>
