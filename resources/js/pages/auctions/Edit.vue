<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import AuctionForm from '@/components/auctions/AuctionForm.vue';
import type { Auction, CarOptions } from '@/types';

defineProps<{ auction: Auction; options: CarOptions }>();
</script>

<template>
    <Head :title="$t('Edit :title', { title: auction.title })" />

    <div class="flex flex-col gap-8">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('Edit') }} {{ auction.title }}
        </h1>
        <AuctionForm
            :form="AuctionController.update.form(auction.id)"
            :options="options"
            :auction="auction"
            :submit-label="$t('Save changes')"
        />
    </div>
</template>
