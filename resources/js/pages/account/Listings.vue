<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import AuctionRow from '@/components/account/AuctionRow.vue';
import { Button } from '@/components/ui/button';
import { formatCents } from '@/lib/auction';

type Row = {
    id: number;
    title: string;
    cover: string | null;
    current_price: number | null;
    starting_price: number;
    reserve_price: number | null;
    ends_at: string;
    bids_count: number;
    status: 'active' | 'sold' | 'unsold';
    payment_status: 'pending' | 'paid' | 'refunded' | null;
};

defineProps<{ listings: Row[] }>();

const statusLabel: Record<Row['status'], string> = {
    active: 'Live',
    sold: 'Sold',
    unsold: 'Not sold',
};
</script>

<template>
    <Head :title="$t('My listings')" />

    <div class="flex max-w-3xl flex-col gap-6">
        <div class="flex items-center justify-between gap-4">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('My listings') }}
            </h1>
            <Button as-child>
                <Link :href="AuctionController.create()">{{
                    $t('Sell a car')
                }}</Link>
            </Button>
        </div>

        <ul
            v-if="listings.length"
            class="divide-y rounded-md border bg-card px-5"
        >
            <AuctionRow
                v-for="row in listings"
                :id="row.id"
                :key="row.id"
                :title="row.title"
                :cover="row.cover"
                :status="$t(statusLabel[row.status])"
                :ends-at="row.ends_at"
                :ended="row.status !== 'active'"
            >
                <template #details>
                    <p class="text-sm text-muted-foreground tabular-nums">
                        {{ row.bids_count }}
                        {{ $t(row.bids_count === 1 ? 'bid' : 'bids') }}
                        <template v-if="row.reserve_price">
                            {{ $t('· reserve') }}
                            {{ formatCents(row.reserve_price) }}</template
                        >
                        <template v-if="row.payment_status">
                            {{ $t('· payment') }}
                            {{
                                row.payment_status === 'paid'
                                    ? $t('received')
                                    : row.payment_status === 'refunded'
                                      ? $t('refunded')
                                      : $t('pending')
                            }}</template
                        >
                    </p>
                </template>
                <template #aside>
                    <p class="text-sm font-semibold tabular-nums">
                        {{
                            formatCents(row.current_price ?? row.starting_price)
                        }}
                    </p>
                </template>
            </AuctionRow>
        </ul>
        <p v-else class="text-sm text-muted-foreground">
            {{ $t("You haven't listed a car yet.") }}
        </p>
    </div>
</template>
