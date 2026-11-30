<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { SlidersHorizontal } from '@lucide/vue';
import { computed, reactive } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import AuctionListRow from '@/components/auctions/AuctionListRow.vue';
import FeaturedCar from '@/components/auctions/FeaturedCar.vue';
import AuctionFilters from '@/components/auctions/AuctionFilters.vue';
import AppSelect from '@/components/AppSelect.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import type {
    AuctionFacets,
    AuctionFilters as Filters,
    AuctionListItem,
    CarOptions,
    Paginated,
} from '@/types';

const props = defineProps<{
    auctions: Paginated<AuctionListItem>;
    filters: Filters;
    facets: AuctionFacets;
    options: CarOptions;
    endingNext: AuctionListItem | null;
    countries: Record<string, string>;
    serverNow: string;
}>();

const state = reactive<Filters>({ ...props.filters });

const activeCount = computed(
    () =>
        Object.entries(state).filter(
            ([key, value]) =>
                key !== 'sort' && (Array.isArray(value) ? value.length : value),
        ).length,
);

function apply() {
    const query = Object.fromEntries(
        Object.entries(state).filter(([, value]) =>
            Array.isArray(value) ? value.length : value,
        ),
    );

    router.get(AuctionController.index.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function reset() {
    Object.keys(state).forEach((key) => delete state[key as keyof Filters]);
    apply();
}

function sortBy(value: string) {
    state.sort = value || undefined;
    apply();
}

const sorts = [
    { value: '', label: 'Ending soonest' },
    { value: 'newest', label: 'Newly listed' },
    { value: 'price_asc', label: 'Price: low to high' },
    { value: 'price_desc', label: 'Price: high to low' },
    { value: 'mileage_asc', label: 'Lowest mileage' },
];
</script>

<template>
    <Head :title="$t('Cars for auction')" />

    <div class="flex flex-col gap-8">
        <section
            class="flex flex-col gap-4 rounded-md bg-navy px-6 py-6 text-navy-foreground sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    {{ $t('Cars for auction') }}
                </h1>
                <p class="text-sm opacity-80">
                    {{
                        $t(
                            auctions.total === 1
                                ? ':count car live · bids update in real time'
                                : ':count cars live · bids update in real time',
                            { count: String(auctions.total) },
                        )
                    }}
                </p>
            </div>
            <FeaturedCar
                v-if="endingNext"
                :auction="endingNext"
                :server-now="serverNow"
                size="compact"
                class="sm:w-96"
            />
        </section>

        <div class="grid gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">
            <aside
                class="hidden flex-col gap-6 self-start rounded-md border bg-card p-5 lg:flex"
                :aria-label="$t('Filters')"
            >
                <h2 class="text-base font-bold">{{ $t('Refine by') }}</h2>
                <AuctionFilters
                    :filters="state"
                    :facets="facets"
                    :options="options"
                    :countries="countries"
                    id-prefix="side"
                    @apply="apply"
                />
                <Button
                    v-if="activeCount"
                    variant="ghost"
                    class="self-start"
                    @click="reset"
                    >{{ $t('Clear filters') }}</Button
                >
            </aside>

            <div class="flex min-w-0 flex-col gap-8">
                <div
                    class="flex flex-wrap items-center justify-between gap-3 rounded-md border bg-card px-5 py-4"
                >
                    <p class="text-lg font-bold tabular-nums">
                        {{
                            $t(
                                auctions.total === 1
                                    ? ':count result'
                                    : ':count results',
                                {
                                    count: String(auctions.total),
                                },
                            )
                        }}
                    </p>
                    <div class="flex min-w-0 items-center gap-2">
                        <Sheet>
                            <SheetTrigger as-child>
                                <Button variant="outline" class="lg:hidden">
                                    <SlidersHorizontal />
                                    {{ $t('Filters') }}
                                    <span
                                        v-if="activeCount"
                                        class="tabular-nums"
                                        >({{ activeCount }})</span
                                    >
                                </Button>
                            </SheetTrigger>
                            <SheetContent
                                side="left"
                                class="overflow-y-auto p-6"
                            >
                                <SheetHeader class="p-0">
                                    <SheetTitle>{{ $t('Filters') }}</SheetTitle>
                                </SheetHeader>
                                <AuctionFilters
                                    :filters="state"
                                    :facets="facets"
                                    :options="options"
                                    :countries="countries"
                                    id-prefix="sheet"
                                    @apply="apply"
                                />
                            </SheetContent>
                        </Sheet>
                        <label for="sort" class="sr-only">{{
                            $t('Sort by')
                        }}</label>
                        <AppSelect
                            id="sort"
                            class="w-44 sm:w-56"
                            :options="
                                sorts
                                    .filter((o) => o.value)
                                    .map((o) => ({
                                        value: o.value,
                                        label: $t(o.label),
                                    }))
                            "
                            :empty-label="$t('Ending soonest')"
                            :model-value="state.sort ?? ''"
                            @update:model-value="sortBy"
                        />
                    </div>
                </div>

                <div v-if="auctions.data.length" class="flex flex-col gap-4">
                    <AuctionListRow
                        v-for="auction in auctions.data"
                        :key="auction.id"
                        :auction="auction"
                        :options="options"
                    />
                </div>

                <div
                    v-else
                    class="flex flex-col items-start gap-4 rounded-md border bg-card p-8"
                >
                    <template v-if="activeCount">
                        <p class="text-muted-foreground">
                            {{ $t('No cars match these filters.') }}
                        </p>
                        <Button variant="outline" @click="reset">{{
                            $t('Clear filters')
                        }}</Button>
                    </template>
                    <template v-else>
                        <p class="text-muted-foreground">
                            {{ $t('No cars are listed yet.') }}
                        </p>
                        <Button as-child>
                            <Link :href="AuctionController.create()">{{
                                $t('Sell a car')
                            }}</Link>
                        </Button>
                    </template>
                </div>

                <nav
                    v-if="auctions.last_page > 1"
                    class="flex items-center justify-between"
                    :aria-label="$t('Pagination')"
                >
                    <Button
                        variant="outline"
                        :disabled="!auctions.prev_page_url"
                        as-child
                    >
                        <Link
                            v-if="auctions.prev_page_url"
                            :href="auctions.prev_page_url"
                            >{{ $t('Previous') }}</Link
                        >
                        <span v-else>{{ $t('Previous') }}</span>
                    </Button>
                    <span class="text-sm text-muted-foreground tabular-nums">
                        {{ $t('Page') }} {{ auctions.current_page }}
                        {{ $t('of') }}
                        {{ auctions.last_page }}
                    </span>
                    <Button
                        variant="outline"
                        :disabled="!auctions.next_page_url"
                        as-child
                    >
                        <Link
                            v-if="auctions.next_page_url"
                            :href="auctions.next_page_url"
                            >{{ $t('Next') }}</Link
                        >
                        <span v-else>{{ $t('Next') }}</span>
                    </Button>
                </nav>
            </div>
        </div>
    </div>
</template>
