<script setup lang="ts">
import { Head, Link, useForm, useHttp } from '@inertiajs/vue3';
import { Plug } from '@lucide/vue';
import { ref, watch } from 'vue';
import AddressFields from '@/components/AddressFields.vue';
import CarrierError from '@/components/CarrierError.vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/i18n';
import { formatMoney } from '@/lib/format';
import { index as carriersIndex } from '@/routes/carriers';
import { create, index, quote, store } from '@/routes/shipments';
import type { Address, Country } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: t('nav.shipments'), href: index() },
            { title: t('shipments.create.title'), href: create() },
        ],
    },
});

const props = defineProps<{
    carriers: { code: string; name: string; description: string }[];
    countries: Country[];
    lastSender: Address | null;
}>();

const emptyAddress = (): Address => ({
    name: '',
    street: '',
    postal_code: '',
    city: '',
    country: 'ES',
    phone: '',
    email: '',
});

const form = useForm({
    carrier: props.carriers.length === 1 ? props.carriers[0].code : '',
    reference: '',
    sender: props.lastSender ?? emptyAddress(),
    recipient: emptyAddress(),
    parcels: 1 as string | number,
    weight_kg: '' as string | number,
});

// People think in kilos; the server only works with whole grams.
const payload = () => {
    const { weight_kg, ...data } = form.data();

    return { ...data, weight_grams: Math.round(Number(weight_kg) * 1000) };
};

const errors = () => form.errors as Partial<Record<string, string>>;

const price = ref<number | null>(null);
// Why there is no price after asking for it.
const noPrice = ref<'quoteFailed' | 'quoteUnknown' | null>(null);
const http = useHttp<Record<string, never>, { price_cents: number | null }>({});

// An old price is worse than none.
watch(
    () => form.data(),
    () => {
        price.value = null;
        noPrice.value = null;
    },
    { deep: true },
);

const askPrice = async () => {
    form.clearErrors();
    noPrice.value = null;

    try {
        const response = await http.transform(payload).submit(quote(), {
            onError: (messages) => form.setError(messages),
        });

        price.value = response?.price_cents ?? null;

        if (response && price.value === null) {
            noPrice.value = 'quoteUnknown';
        }
    } catch {
        noPrice.value = 'quoteFailed';
    }
};

const submit = () => {
    form.transform(payload).submit(store(), { preserveScroll: 'errors' });
};
</script>

<template>
    <Head :title="t('shipments.create.title')" />

    <div class="flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader :title="t('shipments.create.title')" />

        <EmptyState
            v-if="carriers.length === 0"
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

        <form v-else class="space-y-6" @submit.prevent="submit">
            <fieldset class="rounded-xl border p-4 md:p-6">
                <legend class="px-2 font-medium">
                    {{ t('shipments.fields.carrier') }}
                </legend>
                <div class="grid gap-3 md:grid-cols-2">
                    <label
                        v-for="carrier in carriers"
                        :key="carrier.code"
                        class="flex cursor-pointer gap-3 rounded-lg border p-4 has-checked:border-foreground has-checked:bg-muted/50 has-focus-visible:ring-[3px] has-focus-visible:ring-ring"
                    >
                        <input
                            v-model="form.carrier"
                            type="radio"
                            name="carrier"
                            :value="carrier.code"
                            required
                            class="mt-1 size-4 shrink-0 accent-foreground outline-none"
                        />
                        <span class="space-y-1">
                            <span class="block font-medium">{{
                                carrier.name
                            }}</span>
                            <span class="block text-sm text-muted-foreground">{{
                                carrier.description
                            }}</span>
                        </span>
                    </label>
                </div>
            </fieldset>

            <div class="grid items-start gap-6 lg:grid-cols-2">
                <AddressFields
                    v-model="form.sender"
                    party="sender"
                    :countries="countries"
                    :errors="errors()"
                />
                <AddressFields
                    v-model="form.recipient"
                    party="recipient"
                    :countries="countries"
                    :errors="errors()"
                />
            </div>

            <fieldset class="rounded-xl border p-4 md:p-6">
                <legend class="px-2 font-medium">
                    {{ t('shipments.create.package') }}
                </legend>
                <div class="grid items-start gap-4 sm:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="parcels">{{
                            t('shipments.fields.parcels')
                        }}</Label>
                        <Input
                            id="parcels"
                            v-model="form.parcels"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            max="99"
                            required
                            :aria-invalid="!!errors().parcels"
                            aria-describedby="parcels-error"
                        />
                        <InputError
                            id="parcels-error"
                            :message="errors().parcels"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="weight">{{
                            t('shipments.create.weight')
                        }}</Label>
                        <Input
                            id="weight"
                            v-model="form.weight_kg"
                            type="number"
                            inputmode="decimal"
                            min="0.001"
                            max="1000"
                            step="0.001"
                            required
                            :aria-invalid="!!errors().weight_grams"
                            aria-describedby="weight-error"
                        />
                        <InputError
                            id="weight-error"
                            :message="errors().weight_grams"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="reference">{{
                            t('shipments.create.reference')
                        }}</Label>
                        <Input
                            id="reference"
                            v-model="form.reference"
                            maxlength="60"
                            autocomplete="off"
                            :aria-invalid="!!errors().reference"
                            aria-describedby="reference-error"
                        />
                        <InputError
                            id="reference-error"
                            :message="errors().reference"
                        />
                    </div>
                </div>
            </fieldset>

            <CarrierError :message="errors().carrier" />

            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <p aria-live="polite" class="min-h-6">
                    <template v-if="price !== null">
                        {{ t('shipments.fields.price') }}:
                        <strong class="text-lg tabular-nums">{{
                            formatMoney(price)
                        }}</strong>
                    </template>
                    <span v-else-if="noPrice" class="text-sm">{{
                        t(`shipments.create.${noPrice}`)
                    }}</span>
                </p>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="http.processing || form.processing"
                        @click="askPrice"
                    >
                        <Spinner v-if="http.processing" />
                        {{ t('shipments.create.quote') }}
                    </Button>
                    <Button :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        {{ t('shipments.create.submit') }}
                    </Button>
                </div>
            </div>
        </form>
    </div>
</template>
