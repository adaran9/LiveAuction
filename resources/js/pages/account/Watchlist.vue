<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import AuctionRow from '@/components/account/AuctionRow.vue';
import { formatCents } from '@/lib/auction';

type Row = {
    id: number;
    title: string;
    cover: string | null;
    price: number;
    current_price: number | null;
    ends_at: string;
    ended: boolean;
};

defineProps<{ auctions: Row[] }>();
</script>

<template>
    <Head title="Watchlist" />

    <div class="flex max-w-3xl flex-col gap-6">
        <h1 class="text-2xl font-semibold tracking-tight">Watchlist</h1>

        <ul v-if="auctions.length" class="divide-y">
            <AuctionRow
                v-for="row in auctions"
                :id="row.id"
                :key="row.id"
                :title="row.title"
                :cover="row.cover"
                :status="row.ended ? 'Ended' : 'Live'"
                :ends-at="row.ends_at"
                :ended="row.ended"
            >
                <template #aside>
                    <p class="text-sm font-semibold tabular-nums">
                        {{ formatCents(row.price) }}
                    </p>
                </template>
            </AuctionRow>
        </ul>
        <p v-else class="text-sm text-muted-foreground">
            No watched cars. Use “Watch” on a car to follow it here.
            <Link
                :href="AuctionController.index()"
                class="underline underline-offset-4"
                >Browse cars</Link
            >
        </p>
    </div>
</template>
