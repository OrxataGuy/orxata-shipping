<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import CarrierError from '@/components/CarrierError.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/i18n';
import { index } from '@/routes/carriers';
import { store } from '@/routes/connections';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: t('nav.carriers'), href: index() },
            { title: t('carriers.connect.breadcrumb'), href: '' },
        ],
    },
});

defineProps<{
    carrier: { code: string; name: string };
    fields: { name: string; label: string; secret: boolean }[];
    hint: string | null;
    errors: Partial<Record<string, string>>;
}>();
</script>

<template>
    <Head :title="t('carriers.connect.title', { carrier: carrier.name })" />

    <div class="flex w-full max-w-xl flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('carriers.connect.title', { carrier: carrier.name })"
            :description="t('carriers.connect.description')"
        />

        <CarrierError :message="errors.carrier" />

        <Alert v-if="hint">
            <AlertDescription>{{ hint }}</AlertDescription>
        </Alert>

        <Form
            v-bind="store.form(carrier.code)"
            class="space-y-6"
            v-slot="{ errors: fieldErrors, processing }"
        >
            <div v-for="field in fields" :key="field.name" class="grid gap-2">
                <Label :for="field.name">{{ field.label }}</Label>
                <!-- "new-password" stops the browser from filling in the password of this app. -->
                <component
                    :is="field.secret ? PasswordInput : Input"
                    :id="field.name"
                    :name="`credentials.${field.name}`"
                    :autocomplete="field.secret ? 'new-password' : 'off'"
                    required
                    :aria-invalid="!!fieldErrors[`credentials.${field.name}`]"
                    :aria-describedby="`${field.name}-error`"
                />
                <InputError
                    :id="`${field.name}-error`"
                    :message="fieldErrors[`credentials.${field.name}`]"
                />
            </div>

            <p class="text-sm text-muted-foreground">
                {{ t('carriers.connect.storage') }}
            </p>

            <div class="flex flex-wrap gap-3">
                <Button :disabled="processing">
                    <Spinner v-if="processing" />
                    {{ t('carriers.connect.submit') }}
                </Button>
                <Button variant="ghost" as-child>
                    <Link :href="index()">{{ t('common.cancel') }}</Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
