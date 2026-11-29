<script setup lang="ts">
import { formatCents, formatDateTime } from '@/lib/auction';
import type { PublicBid } from '@/types';

defineProps<{
    bids: PublicBid[];
    bidCount: number;
    myBidderNo: number | null;
    ended: boolean;
}>();
</script>

<template>
    <section class="flex flex-col gap-4" aria-labelledby="bids">
        <h2 id="bids" class="text-lg font-semibold">
            Bids
            <span
                v-if="bidCount"
                class="font-normal text-muted-foreground tabular-nums"
                >({{ bidCount }})</span
            >
        </h2>

        <p v-if="!bids.length" class="text-sm text-muted-foreground">
            {{ ended ? 'No bids were placed.' : 'No bids yet.' }}
        </p>

        <ol v-else class="flex max-w-md flex-col divide-y" aria-live="polite">
            <li
                v-for="(bid, index) in bids"
                :key="bid.amount"
                class="flex items-baseline justify-between gap-4 py-2 text-sm"
            >
                <span :class="index === 0 ? 'font-medium' : ''">
                    {{
                        bid.bidder_no === myBidderNo
                            ? 'You'
                            : `Bidder ${bid.bidder_no}`
                    }}
                </span>
                <span class="flex items-baseline gap-4">
                    <span
                        v-if="bid.created_at"
                        class="text-xs text-muted-foreground"
                        >{{ formatDateTime(bid.created_at) }}</span
                    >
                    <span
                        class="tabular-nums"
                        :class="index === 0 ? 'font-semibold' : ''"
                        >{{ formatCents(bid.amount) }}</span
                    >
                </span>
            </li>
        </ol>
        <p
            v-if="bidCount > bids.length"
            class="text-sm text-muted-foreground tabular-nums"
        >
            and {{ bidCount - bids.length }} earlier bids
        </p>
    </section>
</template>
