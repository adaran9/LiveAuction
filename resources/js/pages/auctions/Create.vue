<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import AuctionForm from '@/components/auctions/AuctionForm.vue';
import type { CarOptions } from '@/types';

defineProps<{ options: CarOptions; countries: Record<string, string> }>();
</script>

<template>
    <Head :title="$t('Sell a car')" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('Sell a car') }}
        </h1>
        <AuctionForm
            :form="AuctionController.store.form()"
            :options="options"
            :countries="countries"
            :submit-label="$t('Publish auction')"
        />
    </div>
</template>
