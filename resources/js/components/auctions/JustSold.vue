<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import { formatCents, formatDateTime } from '@/lib/auction';
import type { SoldItem } from '@/types';

defineProps<{ items: SoldItem[] }>();
</script>

<template>
    <section
        v-if="items.length"
        class="flex flex-col gap-4"
        aria-labelledby="just-sold"
    >
        <h2 id="just-sold" class="text-xl font-semibold">
            {{ $t('Just sold') }}
        </h2>
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="item in items" :key="item.id" class="min-w-0">
                <Link
                    :href="AuctionController.show(item.id)"
                    class="flex items-center gap-3 rounded-md border bg-card p-2 pr-4 hover:bg-accent/40 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    <div
                        class="size-16 shrink-0 overflow-hidden rounded-sm bg-muted"
                    >
                        <img
                            v-if="item.cover"
                            :src="item.cover"
                            alt=""
                            class="size-full object-cover"
                        />
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">
                            {{ item.title }}
                        </p>
                        <p class="text-sm tabular-nums">
                            {{ $t('Sold for') }}
                            <span class="font-semibold">{{
                                formatCents(item.price)
                            }}</span>
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ formatDateTime(item.closed_at) }}
                        </p>
                    </div>
                </Link>
            </li>
        </ul>
    </section>
</template>
