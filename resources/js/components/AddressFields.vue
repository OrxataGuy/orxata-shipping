<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import NativeSelect from '@/components/NativeSelect.vue';
import { t } from '@/i18n';
import type { Address, Country } from '@/types';

const address = defineModel<Address>({ required: true });

const props = defineProps<{
    party: 'sender' | 'recipient';
    countries: Country[];
    errors: Partial<Record<string, string>>;
}>();

const error = (field: keyof Address) => props.errors[`${props.party}.${field}`];

// The browser can only fill in the user's own data, so not the recipient's.
const autocomplete = (token: string) =>
    props.party === 'sender' ? token : 'off';

const fields = [
    {
        name: 'name',
        type: 'text',
        autocomplete: 'name',
        class: 'sm:col-span-6',
    },
    {
        name: 'street',
        type: 'text',
        autocomplete: 'street-address',
        class: 'sm:col-span-6',
    },
    {
        name: 'postal_code',
        type: 'text',
        autocomplete: 'postal-code',
        class: 'sm:col-span-2',
    },
    {
        name: 'city',
        type: 'text',
        autocomplete: 'address-level2',
        class: 'sm:col-span-4',
    },
    { name: 'phone', type: 'tel', autocomplete: 'tel', class: 'sm:col-span-3' },
    {
        name: 'email',
        type: 'email',
        autocomplete: 'email',
        class: 'sm:col-span-3',
    },
] as const;
</script>

<template>
    <fieldset class="rounded-xl border p-4 md:p-6">
        <legend class="px-2 font-medium">
            {{ t(`shipments.fields.${party}`) }}
        </legend>

        <div class="grid items-start gap-4 sm:grid-cols-6">
            <div class="grid gap-2 sm:col-span-6">
                <Label :for="`${party}-country`">{{
                    t('address.country')
                }}</Label>
                <NativeSelect
                    :id="`${party}-country`"
                    v-model="address.country"
                    :autocomplete="autocomplete('country')"
                    :aria-invalid="!!error('country')"
                >
                    <option
                        v-for="country in countries"
                        :key="country"
                        :value="country"
                    >
                        {{ t(`countries.${country}`) }}
                    </option>
                </NativeSelect>
                <InputError :message="error('country')" />
            </div>

            <div
                v-for="field in fields"
                :key="field.name"
                class="grid gap-2"
                :class="field.class"
            >
                <Label :for="`${party}-${field.name}`">{{
                    t(`address.${field.name}`)
                }}</Label>
                <Input
                    :id="`${party}-${field.name}`"
                    :model-value="address[field.name] ?? ''"
                    @update:model-value="address[field.name] = String($event)"
                    :type="field.type"
                    :autocomplete="autocomplete(field.autocomplete)"
                    :required="field.name !== 'email'"
                    :aria-invalid="!!error(field.name)"
                    :aria-describedby="`${party}-${field.name}-error`"
                />
                <InputError
                    :id="`${party}-${field.name}-error`"
                    :message="error(field.name)"
                />
            </div>
        </div>
    </fieldset>
</template>
