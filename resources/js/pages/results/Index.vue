<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import ResultsController from '@/actions/App/Http/Controllers/ResultsController';
import AppSelect from '@/components/AppSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatCents, formatDateTime } from '@/lib/auction';
import type { Paginated } from '@/types';

type Result = {
    id: number;
    title: string;
    make: string;
    model: string;
    year: number;
    mileage_km: number;
    cover: string | null;
    closed_at: string | null;
    sold: boolean;
    price: number | null;
};

const props = defineProps<{
    results: Paginated<Result>;
    models: { make: string; model: string; sold: number; median: number }[];
    makes: string[];
    filters: { make?: string | null; model?: string | null };
}>();

const state = reactive({
    make: props.filters.make ?? '',
    model: props.filters.model ?? '',
});

// Models of the chosen make that have sold, for the second filter.
const modelOptions = computed(() =>
    props.models
        .filter((m) => m.make === state.make)
        .map((m) => ({ value: m.model, label: m.model })),
);

function apply() {
    router.get(
        ResultsController.index.url(),
        {
            make: state.make || undefined,
            model: state.make && state.model ? state.model : undefined,
        },
        { preserveScroll: true, preserveState: true, replace: true },
    );
}

function setMake(value: string) {
    state.make = value;
    state.model = '';
    apply();
}
</script>

<template>
    <Head :title="$t('Auction results')" />

    <div class="flex flex-col gap-8">
        <div class="flex flex-col gap-2">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('Auction results') }}
            </h1>
            <p class="text-muted-foreground">
                {{
                    $t(
                        'What cars really sold for on LiveAuction. Use it as a market reference before you bid.',
                    )
                }}
            </p>
        </div>

        <div
            class="flex flex-wrap items-end gap-4 rounded-md border bg-card p-4"
        >
            <div class="grid gap-2">
                <label for="results-make" class="text-sm font-medium">{{
                    $t('Make')
                }}</label>
                <AppSelect
                    id="results-make"
                    class="w-56"
                    :options="makes.map((m) => ({ value: m, label: m }))"
                    :empty-label="$t('All makes')"
                    :model-value="state.make"
                    @update:model-value="setMake"
                />
            </div>
            <div class="grid gap-2">
                <label for="results-model" class="text-sm font-medium">{{
                    $t('Model')
                }}</label>
                <AppSelect
                    id="results-model"
                    class="w-56"
                    :disabled="!state.make"
                    :options="modelOptions"
                    :empty-label="
                        state.make ? $t('Any model') : $t('Choose a make first')
                    "
                    :model-value="state.model"
                    @update:model-value="
                        (v: string) => {
                            state.model = v;
                            apply();
                        }
                    "
                />
            </div>
        </div>

        <section
            v-if="models.length"
            class="flex flex-col gap-3 rounded-md border bg-card p-6"
            aria-labelledby="market"
        >
            <h2 id="market" class="text-lg font-semibold">
                {{ $t('Market reference') }}
            </h2>
            <table class="w-full text-sm">
                <thead class="text-left text-muted-foreground">
                    <tr>
                        <th class="py-2 font-medium">{{ $t('Model') }}</th>
                        <th class="py-2 text-right font-medium">
                            {{ $t('Sold') }}
                        </th>
                        <th class="py-2 text-right font-medium">
                            {{ $t('Median price') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="m in models" :key="m.make + m.model">
                        <td class="py-2">{{ m.make }} {{ m.model }}</td>
                        <td class="py-2 text-right tabular-nums">
                            {{ m.sold }}
                        </td>
                        <td class="py-2 text-right font-medium tabular-nums">
                            {{ formatCents(m.median) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

        <div class="flex flex-col gap-4">
            <p class="text-sm text-muted-foreground">
                {{ $t('Ended auctions:') }} {{ results.total }}
            </p>
            <ul
                v-if="results.data.length"
                class="divide-y rounded-md border bg-card px-5"
            >
                <li
                    v-for="r in results.data"
                    :key="r.id"
                    class="flex items-center gap-4 py-4"
                >
                    <div
                        class="aspect-[4/3] w-24 shrink-0 overflow-hidden rounded-md bg-muted"
                    >
                        <img
                            v-if="r.cover"
                            :src="r.cover"
                            alt=""
                            class="size-full object-cover"
                            loading="lazy"
                        />
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <Link
                            :href="AuctionController.show(r.id)"
                            class="truncate font-medium hover:underline"
                            >{{ r.title }}</Link
                        >
                        <p class="text-sm text-muted-foreground">
                            {{ r.year }} ·
                            {{ r.mileage_km.toLocaleString('en-US') }} km
                            <template v-if="r.closed_at">
                                · {{ $t('Ended') }}
                                {{ formatDateTime(r.closed_at) }}</template
                            >
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-1">
                        <Badge :variant="r.sold ? 'default' : 'secondary'">{{
                            r.sold ? $t('Sold') : $t('Not sold')
                        }}</Badge>
                        <p class="font-semibold tabular-nums">
                            <template v-if="r.price !== null"
                                ><span
                                    v-if="!r.sold"
                                    class="text-sm font-normal text-muted-foreground"
                                    >{{ $t('Bid to') }}
                                </span>
                                {{ formatCents(r.price) }}</template
                            >
                            <template v-else>{{ $t('No bids') }}</template>
                        </p>
                    </div>
                </li>
            </ul>
            <p
                v-else
                class="rounded-md border bg-card p-6 text-muted-foreground"
            >
                {{ $t('No ended auctions match these filters.') }}
            </p>

            <div
                v-if="results.last_page > 1"
                class="flex items-center justify-between gap-4"
            >
                <Button
                    variant="outline"
                    :disabled="!results.prev_page_url"
                    as-child
                >
                    <Link
                        v-if="results.prev_page_url"
                        :href="results.prev_page_url"
                        preserve-scroll
                        >{{ $t('Previous') }}</Link
                    >
                    <span v-else>{{ $t('Previous') }}</span>
                </Button>
                <span class="text-sm text-muted-foreground"
                    >{{ $t('Page') }} {{ results.current_page }} /
                    {{ results.last_page }}</span
                >
                <Button
                    variant="outline"
                    :disabled="!results.next_page_url"
                    as-child
                >
                    <Link
                        v-if="results.next_page_url"
                        :href="results.next_page_url"
                        preserve-scroll
                        >{{ $t('Next') }}</Link
                    >
                    <span v-else>{{ $t('Next') }}</span>
                </Button>
            </div>
        </div>
    </div>
</template>
