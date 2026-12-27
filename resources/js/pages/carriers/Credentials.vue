<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageHeader from '@/components/PageHeader.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/i18n';
import { index } from '@/routes/carriers';
import { create } from '@/routes/connections';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: t('nav.carriers'), href: index() },
            { title: t('carriers.credentials.breadcrumb'), href: '' },
        ],
    },
});

defineProps<{
    carrier: { code: string; name: string };
    credentials: {
        name: string;
        label: string;
        secret: boolean;
        value: string;
    }[];
}>();
</script>

<template>
    <Head :title="t('carriers.credentials.title', { carrier: carrier.name })" />

    <div class="flex w-full max-w-xl flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="t('carriers.credentials.title', { carrier: carrier.name })"
            :description="t('carriers.credentials.description')"
        />

        <div
            v-for="credential in credentials"
            :key="credential.name"
            class="grid gap-2"
        >
            <Label :for="credential.name">{{ credential.label }}</Label>
            <component
                :is="credential.secret ? PasswordInput : Input"
                :id="credential.name"
                :model-value="credential.value"
                readonly
                autocomplete="off"
                class="font-mono"
            />
        </div>

        <div class="flex flex-wrap gap-3">
            <Button variant="outline" as-child>
                <Link :href="create(carrier.code)">{{
                    t('carriers.credentials.change')
                }}</Link>
            </Button>
            <Button variant="ghost" as-child>
                <Link :href="index()">{{ t('common.back') }}</Link>
            </Button>
        </div>
    </div>
</template>
