<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import { useCountdown } from '@/composables/useCountdown';
import { displayPrice, formatCents } from '@/lib/auction';
import type { AuctionListItem } from '@/types';

const props = withDefaults(
    defineProps<{
        auction: AuctionListItem;
        serverNow: string;
        size?: 'large' | 'compact';
    }>(),
    { size: 'large' },
);

const countdown = useCountdown(() => props.auction.ends_at, props.serverNow);
</script>

<template>
    <!-- A real auction as a banner: photo, price and a live countdown. -->
    <Link
        :href="AuctionController.show(auction.id)"
        class="group flex overflow-hidden rounded-md bg-card text-card-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
        :class="size === 'large' ? 'flex-col' : 'items-center gap-3 p-2 pr-4'"
    >
        <div
            class="shrink-0 overflow-hidden bg-muted"
            :class="size === 'large' ? 'aspect-[16/10]' : 'size-16 rounded-sm'"
        >
            <img
                v-if="auction.cover"
                :src="auction.cover.url"
                :alt="auction.title"
                class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.02]"
            />
        </div>
        <div
            class="flex min-w-0 flex-col"
            :class="size === 'large' ? 'gap-1 p-4' : 'gap-0.5'"
        >
            <p class="text-xs font-semibold text-muted-foreground uppercase">
                {{ $t('Ending next') }}
            </p>
            <p
                class="truncate font-semibold group-hover:underline"
                :class="size === 'large' ? 'text-lg' : 'text-sm'"
            >
                {{ auction.title }}
            </p>
            <p class="flex items-baseline gap-3 tabular-nums">
                <span
                    class="font-bold"
                    :class="size === 'large' ? 'text-2xl' : 'text-sm'"
                    >{{ formatCents(displayPrice(auction)) }}</span
                >
                <span
                    class="text-sm font-medium"
                    :class="
                        countdown.lastMinute.value
                            ? 'text-danger'
                            : 'text-muted-foreground'
                    "
                    role="timer"
                    >{{
                        countdown.done.value
                            ? $t('Ending…')
                            : $t('Ends in :time', {
                                  time: countdown.label.value,
                              })
                    }}</span
                >
            </p>
            <p
                v-if="size === 'large'"
                class="text-sm text-muted-foreground tabular-nums"
            >
                {{ auction.bids_count }}
                {{ $t(auction.bids_count === 1 ? 'bid' : 'bids') }}
            </p>
        </div>
    </Link>
</template>
