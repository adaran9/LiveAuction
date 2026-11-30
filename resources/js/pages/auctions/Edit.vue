<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import AuctionForm from '@/components/auctions/AuctionForm.vue';
import type { Auction, CarOptions } from '@/types';

defineProps<{
    auction: Auction;
    options: CarOptions;
    countries: Record<string, string>;
}>();
</script>

<template>
    <Head :title="$t('Edit :title', { title: auction.title })" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('Edit') }} {{ auction.title }}
        </h1>
        <AuctionForm
            :form="AuctionController.update.form(auction.id)"
            :options="options"
            :countries="countries"
            :auction="auction"
            :submit-label="$t('Save changes')"
        />
    </div>
</template>
