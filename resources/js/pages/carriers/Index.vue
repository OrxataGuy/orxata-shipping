<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Circle, CircleCheck } from '@lucide/vue';
import CarrierError from '@/components/CarrierError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/i18n';
import { formatDateTime } from '@/lib/format';
import { index } from '@/routes/carriers';
import { activate, create, deactivate, show } from '@/routes/connections';

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('nav.carriers'), href: index() }],
    },
});

defineProps<{
    carriers: {
        code: string;
        name: string;
        description: string;
        is_fictional: boolean;
        is_tested: boolean;
        connection: {
            id: string;
            is_active: boolean;
            verified_at: string;
        } | null;
    }[];
    errors: Partial<Record<string, string>>;
}>();
</script>

<template>
    <Head :title="t('nav.carriers')" />

    <div class="flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('nav.carriers')"
            :description="t('carriers.index.description')"
        />

        <CarrierError :message="errors.carrier" />

        <ul class="grid gap-4 md:grid-cols-2">
            <li
                v-for="carrier in carriers"
                :key="carrier.code"
                class="flex flex-col gap-4 rounded-xl border p-4 md:p-6"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="mr-auto font-medium">{{ carrier.name }}</h2>
                    <Badge v-if="carrier.is_fictional" variant="outline">{{
                        t('carriers.fictional')
                    }}</Badge>
                    <Badge v-else-if="!carrier.is_tested" variant="outline">{{
                        t('carriers.untested')
                    }}</Badge>
                    <Badge
                        v-if="carrier.connection?.is_active"
                        class="border-transparent bg-green-100 text-green-900 dark:bg-green-950 dark:text-green-200"
                    >
                        <CircleCheck aria-hidden="true" />
                        {{ t('carriers.active') }}
                    </Badge>
                    <Badge v-else variant="secondary">
                        <Circle aria-hidden="true" />
                        {{ t('carriers.inactive') }}
                    </Badge>
                </div>

                <p class="text-sm">{{ carrier.description }}</p>

                <p
                    v-if="carrier.connection"
                    class="text-sm text-muted-foreground"
                >
                    {{
                        t('carriers.verifiedAt', {
                            date: formatDateTime(
                                carrier.connection.verified_at,
                            ),
                        })
                    }}
                </p>

                <div
                    v-if="carrier.connection"
                    class="mt-auto flex flex-wrap gap-3"
                >
                    <Form
                        v-bind="
                            carrier.connection.is_active
                                ? deactivate.form(carrier.connection.id)
                                : activate.form(carrier.connection.id)
                        "
                        :options="{ preserveScroll: true }"
                        v-slot="{ processing }"
                    >
                        <Button
                            :variant="
                                carrier.connection.is_active
                                    ? 'outline'
                                    : 'default'
                            "
                            :disabled="processing"
                        >
                            <Spinner v-if="processing" />
                            {{
                                carrier.connection.is_active
                                    ? t('carriers.deactivate')
                                    : t('carriers.activate')
                            }}
                            <span class="sr-only">{{ carrier.name }}</span>
                        </Button>
                    </Form>
                    <Button variant="ghost" as-child>
                        <Link :href="show(carrier.connection.id)">
                            {{ t('carriers.seeCredentials') }}
                            <span class="sr-only">{{ carrier.name }}</span>
                        </Link>
                    </Button>
                </div>
                <div v-else class="mt-auto">
                    <Button as-child>
                        <Link :href="create(carrier.code)">
                            {{ t('carriers.activate') }}
                            <span class="sr-only">{{ carrier.name }}</span>
                        </Link>
                    </Button>
                </div>
            </li>
        </ul>

        <p class="text-sm text-muted-foreground">
            {{ t('carriers.trademarks') }}
        </p>
    </div>
</template>
