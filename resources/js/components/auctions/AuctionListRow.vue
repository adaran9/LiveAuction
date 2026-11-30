<script setup lang="ts">
import VerifiedBadge from '@/components/auctions/VerifiedBadge.vue';
import { trans } from 'laravel-vue-i18n';
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import { useCountdown } from '@/composables/useCountdown';
import {
    displayPrice,
    formatCents,
    formatKm,
    horsepower,
    labelOf,
} from '@/lib/auction';
import type { AuctionListItem, CarOptions } from '@/types';

const props = defineProps<{ auction: AuctionListItem; options: CarOptions }>();

const a = computed(() => props.auction);
const year = computed(() => new Date(a.value.first_registration).getFullYear());
// List rows tick on the visitor's clock; the car page uses the server clock.
const countdown = useCountdown(() => a.value.ends_at, new Date().toISOString());

const specs = computed(() => [
    String(year.value),
    formatKm(a.value.mileage_km),
    `${a.value.power_kw} kW (${horsepower(a.value.power_kw)} hp)`,
    labelOf(props.options.body_type, a.value.body_type),
    labelOf(props.options.transmission, a.value.transmission),
    a.value.location,
]);

const tags = computed(() =>
    [
        a.value.buy_now_price ? trans('Buy now available') : null,
        a.value.bids_count
            ? trans(a.value.bids_count === 1 ? ':count bid' : ':count bids', {
                  count: String(a.value.bids_count),
              })
            : trans('No bids yet'),
        a.value.damaged ? trans('Damaged') : null,
    ].filter((t): t is string => t !== null),
);
</script>

<template>
    <Link
        :href="AuctionController.show(a.id)"
        class="group flex rounded-md border bg-card focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
    >
        <div class="flex min-w-0 flex-1 flex-col gap-4 p-5">
            <div>
                <h2
                    class="text-base leading-snug uppercase group-hover:underline"
                >
                    <span class="font-bold">{{ a.title }}</span>
                    <span class="text-muted-foreground">
                        - {{ labelOf(options.fuel, a.fuel) }} -
                        {{ formatKm(a.mileage_km) }}</span
                    >
                </h2>
                <p
                    class="flex flex-wrap items-center gap-x-3 text-sm text-muted-foreground"
                >
                    {{ $t('Live auction') }}
                    <VerifiedBadge v-if="a.seller_verified" />
                </p>
            </div>

            <div class="flex flex-col gap-4 sm:flex-row">
                <div class="w-full shrink-0 sm:w-56">
                    <div class="aspect-[3/2] overflow-hidden bg-muted">
                        <img
                            v-if="a.cover"
                            :src="a.cover.url"
                            :alt="a.title"
                            class="size-full object-cover"
                            loading="lazy"
                        />
                    </div>
                    <p
                        class="bg-muted px-3 py-1.5 text-sm font-semibold tabular-nums"
                        :class="countdown.lastMinute.value ? 'text-danger' : ''"
                    >
                        {{ $t('Ends in') }} {{ countdown.label.value }}
                    </p>
                </div>

                <div class="flex min-w-0 flex-1 flex-col gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase">
                            {{
                                a.current_price === null
                                    ? $t('Starting price')
                                    : $t('Current bid')
                            }}
                        </p>
                        <p class="text-xl font-bold tabular-nums">
                            {{ formatCents(displayPrice(a)) }}
                        </p>
                        <p
                            v-if="a.buy_now_price"
                            class="text-sm text-muted-foreground tabular-nums"
                        >
                            {{ $t('Buy now') }}
                            {{ formatCents(a.buy_now_price) }}
                        </p>
                    </div>
                    <ul
                        class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm lg:grid-cols-3"
                    >
                        <li v-for="spec in specs" :key="spec" class="truncate">
                            {{ spec }}
                        </li>
                    </ul>
                </div>
            </div>

            <ul class="flex flex-wrap gap-2">
                <li
                    v-for="tag in tags"
                    :key="tag"
                    class="rounded-sm border px-2 py-0.5 text-xs"
                >
                    {{ tag }}
                </li>
            </ul>
        </div>

        <div
            class="hidden w-10 shrink-0 items-center justify-center border-l text-brand sm:flex"
            aria-hidden="true"
        >
            <ChevronRight class="size-5" />
        </div>
    </Link>
</template>
