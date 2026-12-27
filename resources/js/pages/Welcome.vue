<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { t } from '@/i18n';
import { dashboard, login, register } from '@/routes';
</script>

<template>
    <Head :title="t('home.title')" />

    <main
        class="mx-auto flex min-h-svh max-w-2xl flex-col justify-center gap-6 p-6"
    >
        <p class="text-sm font-medium text-muted-foreground">
            {{ $page.props.name }}
        </p>
        <h1 class="text-3xl font-semibold tracking-tight text-balance">
            {{ t('home.heading') }}
        </h1>
        <p class="text-muted-foreground">{{ t('home.description') }}</p>

        <div class="flex flex-wrap gap-3">
            <Button v-if="$page.props.auth.user" as-child>
                <Link :href="dashboard()">{{ t('home.dashboard') }}</Link>
            </Button>
            <template v-else>
                <Button as-child>
                    <Link :href="login()">{{ t('home.logIn') }}</Link>
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="register()">{{ t('home.register') }}</Link>
                </Button>
            </template>
        </div>
    </main>
</template>
