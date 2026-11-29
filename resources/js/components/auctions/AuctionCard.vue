<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import {
    displayPrice,
    formatCents,
    formatDateTime,
    formatKm,
    labelOf,
} from '@/lib/auction';
import type { AuctionListItem, CarOptions } from '@/types';

const props = defineProps<{
    auction: AuctionListItem;
    options: CarOptions;
}>();

const year = computed(() =>
    new Date(props.auction.first_registration).getFullYear(),
);
</script>

<template>
    <Link
        :href="AuctionController.show(auction.id)"
        class="group flex flex-col overflow-hidden rounded-lg border bg-card focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
    >
        <div class="aspect-[4/3] bg-muted">
            <img
                v-if="auction.cover"
                :src="auction.cover.url"
                :alt="auction.title"
                class="size-full object-cover"
                loading="lazy"
            />
        </div>
        <div class="flex flex-1 flex-col gap-1 p-4">
            <h2 class="font-medium group-hover:underline">
                {{ auction.title }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ year }} · {{ formatKm(auction.mileage_km) }} ·
                {{ labelOf(options.fuel, auction.fuel) }} ·
                {{ labelOf(options.transmission, auction.transmission) }}
            </p>
            <div class="mt-auto flex items-end justify-between pt-4">
                <div>
                    <p class="text-xs text-muted-foreground">
                        {{
                            auction.current_price === null
                                ? $t('Starting price')
                                : `${$t('Current bid')} · ${$t(auction.bids_count === 1 ? ':count bid' : ':count bids', { count: String(auction.bids_count) })}`
                        }}
                    </p>
                    <p class="text-lg font-semibold tabular-nums">
                        {{ formatCents(displayPrice(auction)) }}
                    </p>
                </div>
                <div class="text-right text-xs text-muted-foreground">
                    <p v-if="auction.buy_now_price" class="tabular-nums">
                        {{ $t('Buy now') }}
                        {{ formatCents(auction.buy_now_price) }}
                    </p>
                    <p>
                        {{ $t('Ends') }} {{ formatDateTime(auction.ends_at) }}
                    </p>
                </div>
            </div>
        </div>
    </Link>
</template>
