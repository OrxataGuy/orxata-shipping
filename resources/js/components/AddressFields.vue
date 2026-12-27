<script setup lang="ts">
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import SuggestInput from '@/components/SuggestInput.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useSuggestions } from '@/composables/useSuggestions';
import { t } from '@/i18n';
import type { Address, AddressSuggestion, Country } from '@/types';

const address = defineModel<Address>({ required: true });

const props = defineProps<{
    party: 'sender' | 'recipient';
    countries: Country[];
    errors: Partial<Record<string, string>>;
}>();

const { searchContacts, searchAddresses } = useSuggestions();

const error = (field: keyof Address) => props.errors[`${props.party}.${field}`];

const fieldId = (field: keyof Address) => `${props.party}-${field}`;

// What every field of the form has in common.
const attributes = (field: keyof Address) => ({
    id: fieldId(field),
    required: field !== 'email',
    'aria-invalid': !!error(field),
    'aria-describedby': `${fieldId(field)}-error`,
});

// The browser can only fill in the user's own data, so not the recipient's.
const autocomplete = (token: string) =>
    props.party === 'sender' ? token : 'off';

const chooseContact = (contact: Address) => {
    Object.assign(address.value, { ...contact, email: contact.email ?? '' });
};

const chosenStreet = ref<AddressSuggestion | null>(null);

const searchStreet = async (text: string) => {
    if (address.value.country !== 'ES') {
        return [];
    }

    const chosen = chosenStreet.value;

    if (!chosen || !text.startsWith(chosen.street)) {
        return searchAddresses(text);
    }

    // After a street comes its number, in the same town. After a number, the floor: nothing to propose.
    return chosen.has_number ? [] : searchAddresses(`${text}, ${chosen.city}`);
};

const chooseStreet = (suggestion: AddressSuggestion) => {
    chosenStreet.value = suggestion;
    address.value.street = suggestion.has_number
        ? suggestion.street
        : `${suggestion.street} `;
    address.value.city = suggestion.city;
    address.value.postal_code = suggestion.postal_code ?? '';
};

const simpleFields = [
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
    <fieldset class="min-w-0 rounded-xl border p-4 md:p-6">
        <legend class="px-2 font-medium">
            {{ t(`shipments.fields.${party}`) }}
        </legend>

        <div class="grid items-start gap-4 sm:grid-cols-6">
            <div class="grid gap-2 sm:col-span-6">
                <Label :for="fieldId('name')">{{ t('address.name') }}</Label>
                <SuggestInput
                    v-bind="attributes('name')"
                    v-model="address.name"
                    :list-label="t('address.contacts')"
                    :search="searchContacts"
                    @choose="chooseContact"
                >
                    <template #suggestion="{ suggestion }">
                        <span class="font-medium">{{ suggestion.name }}</span>
                        <span class="text-muted-foreground">
                            {{ suggestion.street }},
                            {{ suggestion.postal_code }}
                            {{ suggestion.city }}
                        </span>
                    </template>
                </SuggestInput>
                <InputError
                    :id="`${fieldId('name')}-error`"
                    :message="error('name')"
                />
            </div>

            <div class="grid gap-2 sm:col-span-6">
                <Label :for="fieldId('country')">{{
                    t('address.country')
                }}</Label>
                <NativeSelect
                    :id="fieldId('country')"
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

            <div class="grid gap-2 sm:col-span-6">
                <Label :for="fieldId('street')">{{
                    t('address.street')
                }}</Label>
                <SuggestInput
                    v-bind="attributes('street')"
                    v-model="address.street"
                    :placeholder="t('address.streetPlaceholder')"
                    :list-label="t('address.streets')"
                    :search="searchStreet"
                    @choose="chooseStreet"
                >
                    <template #suggestion="{ suggestion }">
                        <span class="font-medium">{{ suggestion.street }}</span>
                        <span class="text-muted-foreground">
                            {{ suggestion.postal_code }} {{ suggestion.city }}
                        </span>
                    </template>
                    <template #footer>
                        <!-- The licence of the data asks to name where it comes from. -->
                        <p
                            class="border-t px-3 py-1.5 text-xs text-muted-foreground"
                        >
                            {{ t('address.source') }}
                        </p>
                    </template>
                </SuggestInput>
                <InputError
                    :id="`${fieldId('street')}-error`"
                    :message="error('street')"
                />
            </div>

            <div
                v-for="field in simpleFields"
                :key="field.name"
                class="grid gap-2"
                :class="field.class"
            >
                <Label :for="fieldId(field.name)">{{
                    t(`address.${field.name}`)
                }}</Label>
                <Input
                    v-bind="attributes(field.name)"
                    :model-value="address[field.name] ?? ''"
                    @update:model-value="address[field.name] = String($event)"
                    :type="field.type"
                    :autocomplete="autocomplete(field.autocomplete)"
                />
                <InputError
                    :id="`${fieldId(field.name)}-error`"
                    :message="error(field.name)"
                />
            </div>
        </div>
    </fieldset>
</template>
