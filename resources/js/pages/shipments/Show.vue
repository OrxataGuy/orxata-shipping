<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ChevronsRight, Printer, RefreshCw } from '@lucide/vue';
import { computed, ref } from 'vue';
import CarrierError from '@/components/CarrierError.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import ShipmentStatusBadge from '@/components/ShipmentStatusBadge.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/i18n';
import {
    formatDateTime,
    formatDay,
    formatMoney,
    formatWeight,
} from '@/lib/format';
import { index as carriersIndex } from '@/routes/carriers';
import {
    cancel,
    index,
    label as labelRoute,
    pickup,
    refresh,
    simulate,
} from '@/routes/shipments';
import type { ShipmentDetail } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: t('nav.shipments'), href: index() },
            { title: t('shipments.show.title'), href: '' },
        ],
    },
});

const props = defineProps<{
    shipment: ShipmentDetail;
    carrierIsActive: boolean;
    can: {
        label: boolean;
        refresh: boolean;
        cancel: boolean;
        requestPickup: boolean;
        simulate: boolean;
    };
    errors: Partial<Record<string, string>>;
}>();

const cancelOpen = ref(false);

const facts = computed(() => [
    {
        label: t('shipments.fields.carrier'),
        value: props.shipment.carrier,
    },
    {
        label: t('shipments.fields.trackingNumber'),
        value: props.shipment.tracking_number ?? '—',
    },
    {
        label: t('shipments.fields.reference'),
        value: props.shipment.reference ?? '—',
    },
    {
        label: t('shipments.fields.parcels'),
        value: String(props.shipment.parcels),
    },
    {
        label: t('shipments.fields.weight'),
        value: formatWeight(props.shipment.weight_grams),
    },
    {
        label: t('shipments.fields.price'),
        value:
            props.shipment.price_cents === null
                ? '—'
                : formatMoney(props.shipment.price_cents),
    },
]);

const parties = ['sender', 'recipient'] as const;
</script>

<template>
    <Head :title="t('shipments.show.title')" />

    <div class="flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="
                t('shipments.show.heading', {
                    name: shipment.recipient_name,
                    city: shipment.recipient_city,
                })
            "
            :description="
                t('shipments.show.createdAt', {
                    date: formatDateTime(shipment.created_at),
                })
            "
        >
            <ShipmentStatusBadge
                :status="shipment.status"
                class="px-3 py-1 text-sm"
            />
        </PageHeader>

        <CarrierError :message="errors.carrier" />

        <Alert v-if="shipment.status === 'unconfirmed'">
            <AlertTitle class="line-clamp-none">{{
                t('shipments.show.unconfirmed')
            }}</AlertTitle>
            <AlertDescription>{{
                t('shipments.show.unconfirmedText')
            }}</AlertDescription>
        </Alert>

        <Alert v-if="!carrierIsActive">
            <AlertTitle class="line-clamp-none">{{
                t('shipments.show.inactive', { carrier: shipment.carrier })
            }}</AlertTitle>
            <AlertDescription>
                <p>
                    {{ t('shipments.show.inactiveText') }}
                    <Link :href="carriersIndex()" class="underline">{{
                        t('carriers.goActivate')
                    }}</Link>
                </p>
            </AlertDescription>
        </Alert>

        <div
            v-if="can.label || can.refresh || can.simulate || can.cancel"
            class="flex flex-wrap gap-3"
        >
            <!-- A plain link: the browser downloads it, or comes back here with the error. -->
            <Button v-if="can.label" as-child>
                <a :href="labelRoute.url(shipment.id)">
                    <Printer aria-hidden="true" />
                    {{ t('shipments.show.label') }}
                </a>
            </Button>

            <Form
                v-if="can.refresh"
                v-bind="refresh.form(shipment.id)"
                :options="{ preserveScroll: true }"
                v-slot="{ processing }"
            >
                <Button variant="outline" :disabled="processing">
                    <Spinner v-if="processing" />
                    <RefreshCw v-else aria-hidden="true" />
                    {{ t('shipments.show.refresh') }}
                </Button>
            </Form>

            <Form
                v-if="can.simulate"
                v-bind="simulate.form(shipment.id)"
                :options="{ preserveScroll: true }"
                v-slot="{ processing }"
            >
                <Button variant="outline" :disabled="processing">
                    <Spinner v-if="processing" />
                    <ChevronsRight v-else aria-hidden="true" />
                    {{ t('shipments.show.simulate') }}
                </Button>
            </Form>

            <Dialog v-if="can.cancel" v-model:open="cancelOpen">
                <DialogTrigger as-child>
                    <Button variant="outline">{{
                        t('shipments.show.cancel')
                    }}</Button>
                </DialogTrigger>
                <DialogContent>
                    <Form
                        v-bind="cancel.form(shipment.id)"
                        class="space-y-6"
                        :options="{ preserveScroll: true }"
                        @finish="cancelOpen = false"
                        v-slot="{ processing }"
                    >
                        <DialogHeader>
                            <DialogTitle>{{
                                t('shipments.show.cancelTitle')
                            }}</DialogTitle>
                            <DialogDescription>{{
                                t('shipments.show.cancelText', {
                                    carrier: shipment.carrier,
                                })
                            }}</DialogDescription>
                        </DialogHeader>
                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button type="button" variant="secondary">{{
                                    t('common.back')
                                }}</Button>
                            </DialogClose>
                            <Button
                                variant="destructive"
                                :disabled="processing"
                            >
                                <Spinner v-if="processing" />
                                {{ t('shipments.show.cancel') }}
                            </Button>
                        </DialogFooter>
                    </Form>
                </DialogContent>
            </Dialog>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section
                    aria-labelledby="facts-title"
                    class="rounded-xl border p-4 md:p-6"
                >
                    <h2 id="facts-title" class="mb-4 font-medium">
                        {{ t('shipments.show.facts') }}
                    </h2>
                    <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                        <div v-for="fact in facts" :key="fact.label">
                            <dt class="text-muted-foreground">
                                {{ fact.label }}
                            </dt>
                            <dd class="font-medium break-words">
                                {{ fact.value }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <div class="grid gap-6 sm:grid-cols-2">
                    <section
                        v-for="party in parties"
                        :key="party"
                        :aria-labelledby="`${party}-title`"
                        class="rounded-xl border p-4 text-sm md:p-6"
                    >
                        <h2
                            :id="`${party}-title`"
                            class="mb-4 text-base font-medium"
                        >
                            {{ t(`shipments.fields.${party}`) }}
                        </h2>
                        <address class="space-y-0.5 break-words not-italic">
                            <p class="font-medium">
                                {{ shipment[party].name }}
                            </p>
                            <p>{{ shipment[party].street }}</p>
                            <p>
                                {{ shipment[party].postal_code }}
                                {{ shipment[party].city }}
                            </p>
                            <p>
                                {{ t(`countries.${shipment[party].country}`) }}
                            </p>
                            <p class="pt-2 text-muted-foreground">
                                {{ shipment[party].phone }}
                            </p>
                            <p
                                v-if="shipment[party].email"
                                class="text-muted-foreground"
                            >
                                {{ shipment[party].email }}
                            </p>
                        </address>
                    </section>
                </div>

                <section
                    v-if="shipment.pickup || can.requestPickup"
                    aria-labelledby="pickup-title"
                    class="rounded-xl border p-4 md:p-6"
                >
                    <h2 id="pickup-title" class="mb-1 font-medium">
                        {{ t('shipments.pickup.title') }}
                    </h2>
                    <p v-if="shipment.pickup" class="text-sm">
                        {{
                            t('shipments.pickup.requested', {
                                date: formatDay(shipment.pickup.date),
                                from: shipment.pickup.from,
                                until: shipment.pickup.until,
                                reference: shipment.pickup.reference,
                            })
                        }}
                    </p>
                    <Form
                        v-else
                        v-bind="pickup.form(shipment.id)"
                        :options="{ preserveScroll: true }"
                        class="space-y-4"
                        v-slot="{ errors: pickupErrors, processing }"
                    >
                        <p class="text-sm text-muted-foreground">
                            {{ t('shipments.pickup.description') }}
                        </p>
                        <div class="grid items-start gap-4 sm:grid-cols-3">
                            <div class="grid gap-2">
                                <Label for="date">{{
                                    t('shipments.pickup.date')
                                }}</Label>
                                <Input
                                    id="date"
                                    name="date"
                                    type="date"
                                    required
                                    :aria-invalid="!!pickupErrors.date"
                                    aria-describedby="date-error"
                                />
                                <InputError
                                    id="date-error"
                                    :message="pickupErrors.date"
                                />
                            </div>
                            <div class="grid gap-2">
                                <Label for="from">{{
                                    t('shipments.pickup.from')
                                }}</Label>
                                <Input
                                    id="from"
                                    name="from"
                                    type="time"
                                    default-value="09:00"
                                    required
                                    :aria-invalid="!!pickupErrors.from"
                                    aria-describedby="from-error"
                                />
                                <InputError
                                    id="from-error"
                                    :message="pickupErrors.from"
                                />
                            </div>
                            <div class="grid gap-2">
                                <Label for="until">{{
                                    t('shipments.pickup.until')
                                }}</Label>
                                <Input
                                    id="until"
                                    name="until"
                                    type="time"
                                    default-value="14:00"
                                    required
                                    :aria-invalid="!!pickupErrors.until"
                                    aria-describedby="until-error"
                                />
                                <InputError
                                    id="until-error"
                                    :message="pickupErrors.until"
                                />
                            </div>
                        </div>
                        <Button variant="outline" :disabled="processing">
                            <Spinner v-if="processing" />
                            {{ t('shipments.pickup.submit') }}
                        </Button>
                    </Form>
                </section>
            </div>

            <section
                aria-labelledby="history-title"
                class="rounded-xl border p-4 md:p-6"
            >
                <h2 id="history-title" class="mb-4 font-medium">
                    {{ t('shipments.show.history') }}
                </h2>
                <ol v-if="shipment.events.length > 0" class="space-y-4">
                    <li
                        v-for="event in shipment.events"
                        :key="event.status"
                        class="space-y-1"
                    >
                        <ShipmentStatusBadge :status="event.status" />
                        <p class="text-sm text-muted-foreground">
                            <time :datetime="event.occurred_at">{{
                                formatDateTime(event.occurred_at)
                            }}</time>
                        </p>
                    </li>
                </ol>
                <p v-else class="text-sm text-muted-foreground">
                    {{ t('shipments.show.noHistory') }}
                </p>
            </section>
        </div>
    </div>
</template>
