<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import AuctionForm from '@/components/auctions/AuctionForm.vue';
import type { CarOptions } from '@/types';

defineProps<{ options: CarOptions }>();
</script>

<template>
    <Head :title="$t('Sell a car')" />

    <div class="flex flex-col gap-8">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('Sell a car') }}
        </h1>
        <AuctionForm
            :form="AuctionController.store.form()"
            :options="options"
            :submit-label="$t('Publish auction')"
        />
    </div>
</template>
