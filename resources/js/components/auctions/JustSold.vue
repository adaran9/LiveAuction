<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { onMounted, ref } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import { Button } from '@/components/ui/button';
import { formatCents, formatDateTime } from '@/lib/auction';
import type { SoldItem } from '@/types';

defineProps<{ items: SoldItem[] }>();

// Native horizontal scroll with snap points: swipe on touch, arrows on desktop.
const track = ref<HTMLElement | null>(null);
const atStart = ref(true);
const atEnd = ref(false);

function update() {
    const el = track.value;
    if (!el) {
        return;
    }
    // A few px of tolerance: snapping can leave the track slightly off the exact edge.
    atStart.value = el.scrollLeft <= 8;
    atEnd.value = el.scrollLeft + el.clientWidth >= el.scrollWidth - 8;
}

function page(direction: 1 | -1) {
    const el = track.value;
    if (!el) {
        return;
    }
    const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)')
        .matches;
    el.scrollBy({
        left: direction * el.clientWidth * 0.9,
        behavior: smooth ? 'smooth' : 'auto',
    });
}

onMounted(update);
</script>

<template>
    <section
        v-if="items.length"
        class="flex flex-col gap-4"
        aria-labelledby="just-sold"
        aria-roledescription="carousel"
    >
        <div class="flex items-center justify-between gap-4">
            <h2 id="just-sold" class="text-xl font-semibold">
                {{ $t('Just sold') }}
            </h2>
            <div class="flex gap-2">
                <Button
                    variant="outline"
                    size="icon"
                    class="rounded-full"
                    :disabled="atStart"
                    :aria-label="$t('Previous')"
                    @click="page(-1)"
                >
                    <ChevronLeft class="size-4" />
                </Button>
                <Button
                    variant="outline"
                    size="icon"
                    class="rounded-full"
                    :disabled="atEnd"
                    :aria-label="$t('Next')"
                    @click="page(1)"
                >
                    <ChevronRight class="size-4" />
                </Button>
            </div>
        </div>

        <ul
            ref="track"
            class="-mx-1 flex snap-x snap-mandatory [scrollbar-width:none] gap-4 overflow-x-auto px-1 pb-1"
            @scroll.passive="update"
        >
            <li
                v-for="item in items"
                :key="item.id"
                class="w-4/5 shrink-0 snap-start sm:w-1/2 lg:w-1/3"
            >
                <Link
                    :href="AuctionController.show(item.id)"
                    class="flex h-full items-center gap-3 rounded-md border bg-card p-2 pr-4 hover:bg-accent/40 focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    <div
                        class="size-16 shrink-0 overflow-hidden rounded-sm bg-muted"
                    >
                        <img
                            v-if="item.cover"
                            :src="item.cover"
                            alt=""
                            class="size-full object-cover"
                            loading="lazy"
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
