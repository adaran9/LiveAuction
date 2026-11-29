<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';
import { Head, Link, router } from '@inertiajs/vue3';
import { Gavel, KeyRound, Search } from '@lucide/vue';
import { ref } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import AuctionCard from '@/components/auctions/AuctionCard.vue';
import FeaturedCar from '@/components/auctions/FeaturedCar.vue';
import JustSold from '@/components/auctions/JustSold.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { register } from '@/routes';
import type { AuctionListItem, CarOptions, HomeStats, SoldItem } from '@/types';

defineProps<{
    endingSoon: AuctionListItem[];
    newest: AuctionListItem[];
    makes: string[];
    options: CarOptions;
    stats: HomeStats;
    recentlySold: SoldItem[];
    serverNow: string;
}>();

const make = ref('');

const steps = [
    {
        icon: Search,
        title: 'Find your car',
        body: trans(
            'Filter by make, fuel, year, mileage and price. Every listing has real photos, full specs and a live countdown.',
        ),
        cta: 'Browse cars',
        href: AuctionController.index(),
    },
    {
        icon: Gavel,
        title: 'Bid live',
        body: trans(
            'Create a free account and bid. Every new bid appears for everyone instantly, and a bid in the last minute adds one more minute.',
        ),
        cta: 'Create an account',
        href: register(),
    },
    {
        icon: KeyRound,
        title: 'Win and pay',
        body: trans(
            'The highest bid when the timer ends wins, if it meets the reserve. Pay from My bids and arrange the pick-up.',
        ),
        cta: 'See cars ending soon',
        href: AuctionController.index(),
    },
];

function search() {
    router.get(
        AuctionController.index.url(),
        make.value ? { make: make.value } : {},
    );
}
</script>

<template>
    <Head :title="$t('Live car auctions')" />

    <div class="flex flex-col gap-12">
        <section
            class="grid gap-6 overflow-hidden rounded-md bg-navy p-6 text-navy-foreground sm:p-8 lg:grid-cols-[1fr_minmax(0,26rem)] lg:items-center"
        >
            <div class="flex flex-col gap-6">
                <div class="flex flex-col gap-3">
                    <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">
                        {{ $t('Live car auctions') }}
                    </h1>
                    <p class="max-w-xl text-lg opacity-85">
                        {{
                            $t(
                                'Real cars with photos and full specs. Bid live and watch every new bid arrive instantly.',
                            )
                        }}
                    </p>
                </div>

                <dl class="flex flex-wrap gap-x-8 gap-y-3">
                    <div>
                        <dt class="text-sm opacity-75">
                            {{ $t('Live now') }}
                        </dt>
                        <dd class="text-2xl font-bold tabular-nums">
                            {{ stats.live }}
                            {{ $t(stats.live === 1 ? 'car' : 'cars') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm opacity-75">
                            {{ $t('Bids, last 24 h') }}
                        </dt>
                        <dd class="text-2xl font-bold tabular-nums">
                            {{ stats.bidsToday }}
                        </dd>
                    </div>
                </dl>

                <form
                    class="flex flex-col gap-2 sm:flex-row"
                    role="search"
                    @submit.prevent="search"
                >
                    <label for="home-make" class="sr-only">{{
                        $t('Make')
                    }}</label>
                    <NativeSelect
                        id="home-make"
                        class="h-11 bg-card text-card-foreground sm:w-64 dark:bg-card"
                        :value="make"
                        @change="
                            make = ($event.target as HTMLSelectElement).value
                        "
                    >
                        <option value="">{{ $t('All makes') }}</option>
                        <option v-for="m in makes" :key="m" :value="m">
                            {{ m }}
                        </option>
                    </NativeSelect>
                    <Button
                        type="submit"
                        size="lg"
                        class="h-11 rounded-full bg-brand px-6 text-brand-foreground hover:bg-brand/90"
                        >{{ $t('Browse cars') }}</Button
                    >
                </form>
            </div>

            <FeaturedCar
                v-if="endingSoon[0]"
                :auction="endingSoon[0]"
                :server-now="serverNow"
            />
        </section>

        <JustSold :items="recentlySold" />

        <template v-if="endingSoon.length">
            <section class="flex flex-col gap-6" aria-labelledby="ending-soon">
                <div class="flex items-baseline justify-between">
                    <h2 id="ending-soon" class="text-xl font-semibold">
                        {{ $t('Ending soon') }}
                    </h2>
                    <Link
                        :href="AuctionController.index()"
                        class="inline-flex h-6 items-center text-sm underline-offset-4 hover:underline"
                        >{{ $t('See all') }}</Link
                    >
                </div>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <AuctionCard
                        v-for="auction in endingSoon"
                        :key="auction.id"
                        :auction="auction"
                        :options="options"
                    />
                </div>
            </section>

            <section class="flex flex-col gap-6" aria-labelledby="newest">
                <div class="flex items-baseline justify-between">
                    <h2 id="newest" class="text-xl font-semibold">
                        {{ $t('Just listed') }}
                    </h2>
                    <Link
                        :href="
                            AuctionController.index({
                                query: { sort: 'newest' },
                            })
                        "
                        class="inline-flex h-6 items-center text-sm underline-offset-4 hover:underline"
                        >{{ $t('See all') }}</Link
                    >
                </div>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <AuctionCard
                        v-for="auction in newest"
                        :key="auction.id"
                        :auction="auction"
                        :options="options"
                    />
                </div>
            </section>
        </template>

        <section
            v-else
            class="flex flex-col items-start gap-4 rounded-lg border p-8"
        >
            <p class="text-muted-foreground">
                {{ $t('No cars are listed yet.') }}
            </p>
            <Button as-child>
                <Link :href="AuctionController.create()">{{
                    $t('Sell a car')
                }}</Link>
            </Button>
        </section>

        <section class="flex flex-col gap-6" aria-labelledby="how">
            <div class="flex flex-col gap-1">
                <h2 id="how" class="text-2xl font-bold tracking-tight">
                    {{ $t('How it works') }}
                </h2>
                <p class="text-muted-foreground">
                    {{ $t('From browsing to keys in hand, in three steps.') }}
                </p>
            </div>
            <ol class="grid gap-4 md:grid-cols-3">
                <li
                    v-for="(step, index) in steps"
                    :key="step.title"
                    class="flex flex-col gap-4 rounded-md border bg-card p-6"
                >
                    <div class="flex items-center justify-between">
                        <span
                            class="flex size-11 items-center justify-center rounded-full bg-brand/10 text-brand"
                            aria-hidden="true"
                        >
                            <component :is="step.icon" class="size-5" />
                        </span>
                        <span
                            class="text-sm font-semibold text-muted-foreground tabular-nums"
                            >{{ $t('Step') }} {{ index + 1 }}</span
                        >
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <h3 class="text-lg font-semibold">
                            {{ $t(step.title) }}
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            {{ $t(step.body) }}
                        </p>
                    </div>
                    <Link
                        :href="step.href"
                        class="mt-auto inline-flex h-6 items-center text-sm font-medium text-brand underline-offset-4 hover:underline"
                        >{{ $t(step.cta) }} →</Link
                    >
                </li>
            </ol>
        </section>
    </div>
</template>
