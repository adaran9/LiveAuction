<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import AuctionCard from '@/components/auctions/AuctionCard.vue';
import { Button } from '@/components/ui/button';
import type { Auction, CarOptions, Paginated } from '@/types';

defineProps<{ auctions: Paginated<Auction>; options: CarOptions }>();
</script>

<template>
    <Head title="Cars for auction" />

    <div class="flex flex-col gap-8">
        <header class="flex items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Cars for auction
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ auctions.total }}
                    {{ auctions.total === 1 ? 'car' : 'cars' }}
                </p>
            </div>
        </header>

        <div
            v-if="auctions.data.length"
            class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
        >
            <AuctionCard
                v-for="auction in auctions.data"
                :key="auction.id"
                :auction="auction"
                :options="options"
            />
        </div>

        <div
            v-else
            class="flex flex-col items-start gap-4 rounded-lg border p-8"
        >
            <p class="text-muted-foreground">No cars are listed yet.</p>
            <Button as-child>
                <Link :href="AuctionController.create()">Sell a car</Link>
            </Button>
        </div>

        <nav
            v-if="auctions.last_page > 1"
            class="flex items-center justify-between"
            aria-label="Pagination"
        >
            <Button
                variant="outline"
                :disabled="!auctions.prev_page_url"
                as-child
            >
                <Link
                    v-if="auctions.prev_page_url"
                    :href="auctions.prev_page_url"
                    preserve-scroll
                    >Previous</Link
                >
                <span v-else>Previous</span>
            </Button>
            <span class="text-sm text-muted-foreground">
                Page {{ auctions.current_page }} of {{ auctions.last_page }}
            </span>
            <Button
                variant="outline"
                :disabled="!auctions.next_page_url"
                as-child
            >
                <Link
                    v-if="auctions.next_page_url"
                    :href="auctions.next_page_url"
                    preserve-scroll
                    >Next</Link
                >
                <span v-else>Next</span>
            </Button>
        </nav>
    </div>
</template>
