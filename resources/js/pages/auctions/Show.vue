<script setup lang="ts">
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onUnmounted, ref, watch } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import BidForm from '@/components/auctions/BidForm.vue';
import BidHistory from '@/components/auctions/BidHistory.vue';
import BuyNow from '@/components/auctions/BuyNow.vue';
import WatchButton from '@/components/auctions/WatchButton.vue';
import PaymentController from '@/actions/App/Http/Controllers/PaymentController';
import { Badge } from '@/components/ui/badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    formatCents,
    formatDateTime,
    formatKm,
    horsepower,
    labelOf,
} from '@/lib/auction';
import { login } from '@/routes';
import { useCountdown } from '@/composables/useCountdown';
import { useLiveBids } from '@/composables/useLiveBids';
import type { Auction, CarOptions, PublicBid } from '@/types';

const props = defineProps<{
    auction: Auction;
    canEdit: boolean;
    isSeller: boolean;
    isWinner: boolean;
    ended: boolean;
    serverNow: string;
    options: CarOptions;
    bids: PublicBid[];
    bidCount: number;
    minNextBid: number;
    myBidderNo: number | null;
    reserveMet: boolean | null;
    isWatching: boolean;
    payment: { id: number; status: 'pending' | 'paid' } | null;
}>();

const page = usePage();
const isGuest = computed(() => !page.props.auth.user);

const { live, iLead, outbid } = useLiveBids(props);
const countdown = useCountdown(() => live.endsAt, props.serverNow);
const price = computed(() => live.currentPrice ?? props.auction.starting_price);

// When the timer runs out on an open page, fetch the ended state from the server,
// retrying while the server still says open (a request can land just before ends_at).
let retry: ReturnType<typeof setTimeout> | undefined;

function refreshEnded() {
    router.reload({
        only: [
            'auction',
            'ended',
            'canEdit',
            'isWinner',
            'bids',
            'bidCount',
            'reserveMet',
            'payment',
        ],
        onFinish: () => {
            // Retry only while the local timer is still at zero: an anti-sniping
            // extension arriving with the reload restarts the countdown instead.
            if (!props.ended && countdown.done.value) {
                retry = setTimeout(refreshEnded, 1500);
            }
        },
    });
}

watch(countdown.done, (done) => {
    if (done && !props.ended) {
        refreshEnded();
    }
});

onUnmounted(() => clearTimeout(retry));

const priceLabel = computed(() => {
    const hasBid = live.currentPrice !== null;

    if (props.ended) {
        if (!hasBid) {
            return 'Ended without bids';
        }

        return live.reserveMet === false ? 'Reserve not met' : 'Sold for';
    }

    return hasBid ? 'Current bid' : 'Starting price';
});
const lockedError = computed(
    () => (page.props.errors as Record<string, string>).auction,
);

const selected = ref(0);
const current = computed(() => props.auction.images[selected.value]);

const specs = computed(() => {
    const a = props.auction;

    return [
        ['Make', a.make],
        ['Model', a.model],
        ['Version', a.variant ?? '—'],
        [
            'First registration',
            new Intl.DateTimeFormat('en-US', {
                month: 'short',
                year: 'numeric',
            }).format(new Date(a.first_registration)),
        ],
        ['Mileage', formatKm(a.mileage_km)],
        ['Fuel', labelOf(props.options.fuel, a.fuel)],
        ['Gearbox', labelOf(props.options.transmission, a.transmission)],
        ['Power', `${a.power_kw} kW (${horsepower(a.power_kw)} hp)`],
        ['Engine', a.engine_cc ? `${a.engine_cc} cc` : '—'],
        ['Body', labelOf(props.options.body_type, a.body_type)],
        ['Color', a.color],
        ['Doors / seats', `${a.doors} / ${a.seats}`],
        ['Damaged', a.damaged ? 'Yes' : 'No'],
        ['Location', a.location],
        ...(a.vin !== undefined ? [['VIN', a.vin ?? '—']] : []),
    ];
});
</script>

<template>
    <Head :title="auction.title" />

    <div class="flex flex-col gap-8">
        <Alert v-if="lockedError" variant="destructive">
            <AlertDescription>{{ lockedError }}</AlertDescription>
        </Alert>

        <div class="grid gap-8 lg:grid-cols-[3fr_2fr]">
            <section class="flex flex-col gap-4" aria-label="Photos">
                <div class="aspect-[4/3] overflow-hidden rounded-lg bg-muted">
                    <img
                        v-if="current"
                        :src="current.url"
                        :alt="`${auction.title}, photo ${selected + 1} of ${auction.images.length}`"
                        class="size-full object-cover"
                    />
                </div>
                <p
                    v-if="current?.credit"
                    class="-mt-2 text-xs text-muted-foreground"
                >
                    Photo:
                    <a
                        :href="current.credit_url ?? undefined"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="underline underline-offset-2"
                        >{{ current.credit }}</a
                    >
                </p>
                <div
                    v-if="auction.images.length > 1"
                    class="grid grid-cols-6 gap-2"
                >
                    <button
                        v-for="(image, index) in auction.images"
                        :key="image.id"
                        type="button"
                        class="aspect-[4/3] overflow-hidden rounded-md border-2 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        :class="
                            index === selected
                                ? 'border-foreground'
                                : 'border-transparent'
                        "
                        :aria-label="`Show photo ${index + 1}`"
                        :aria-current="index === selected"
                        @click="selected = index"
                    >
                        <img
                            :src="image.url"
                            alt=""
                            class="size-full object-cover"
                        />
                    </button>
                </div>
            </section>

            <section class="flex flex-col gap-6">
                <div class="flex flex-col gap-1">
                    <div class="flex items-start justify-between gap-4">
                        <h1 class="text-2xl font-semibold tracking-tight">
                            {{ auction.title }}
                        </h1>
                        <WatchButton
                            v-if="!isGuest && !isSeller"
                            class="shrink-0"
                            :auction-id="auction.id"
                            :watching="isWatching"
                        />
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {{ formatKm(auction.mileage_km) }} ·
                        {{ labelOf(options.fuel, auction.fuel) }} ·
                        {{
                            labelOf(options.transmission, auction.transmission)
                        }}
                        · {{ auction.location }}
                    </p>
                </div>

                <div class="flex flex-col gap-1 rounded-lg border p-6">
                    <div class="text-sm text-muted-foreground">
                        {{ priceLabel }}
                        <Badge
                            v-if="!ended && live.reserveMet !== null"
                            variant="secondary"
                            class="ml-2 align-middle"
                            >{{
                                live.reserveMet
                                    ? 'Reserve met'
                                    : 'Reserve not met'
                            }}</Badge
                        >
                    </div>
                    <p
                        class="text-4xl font-semibold tabular-nums"
                        :class="{
                            'text-muted-foreground':
                                ended && live.currentPrice === null,
                        }"
                        aria-live="polite"
                    >
                        {{ formatCents(price) }}
                    </p>

                    <p v-if="!ended" class="text-sm text-muted-foreground">
                        Ends in
                        <span
                            role="timer"
                            class="font-medium tabular-nums"
                            :class="
                                countdown.lastMinute.value
                                    ? 'text-danger'
                                    : 'text-foreground'
                            "
                            >{{ countdown.label.value }}</span
                        >
                        · {{ formatDateTime(live.endsAt) }} · Minimum increment
                        {{ formatCents(auction.min_increment) }}
                    </p>
                    <p v-else class="text-sm text-muted-foreground">
                        Ended {{ formatDateTime(auction.ends_at) }}
                    </p>

                    <div
                        v-if="isWinner"
                        class="flex flex-wrap items-center justify-between gap-2 pt-2"
                    >
                        <p class="font-medium" role="status">
                            You won this auction.
                        </p>
                        <Button
                            v-if="payment"
                            as-child
                            :variant="
                                payment.status === 'paid'
                                    ? 'outline'
                                    : 'default'
                            "
                        >
                            <Link :href="PaymentController.show(payment.id)">{{
                                payment.status === 'paid'
                                    ? 'Paid · receipt'
                                    : 'Complete payment'
                            }}</Link>
                        </Button>
                    </div>

                    <p
                        v-if="isSeller && auction.reserve_price"
                        class="text-sm text-muted-foreground"
                    >
                        Your reserve: {{ formatCents(auction.reserve_price) }}
                        (hidden from buyers)
                    </p>

                    <template v-if="!ended">
                        <div v-if="isGuest" class="pt-4">
                            <Button
                                as-child
                                size="lg"
                                class="w-full rounded-full bg-brand px-6 text-brand-foreground hover:bg-brand/90 sm:w-auto"
                            >
                                <Link :href="login()">Log in to bid</Link>
                            </Button>
                        </div>
                        <p
                            v-else-if="isSeller"
                            class="pt-2 text-sm text-muted-foreground"
                        >
                            This is your listing.
                        </p>
                        <p
                            v-else-if="iLead"
                            class="pt-4 font-medium"
                            role="status"
                        >
                            You are the highest bidder.
                        </p>
                        <div v-else class="flex flex-col gap-2 pt-4">
                            <p v-if="outbid" class="font-medium" role="status">
                                You've been outbid.
                            </p>
                            <BidForm
                                :auction-id="auction.id"
                                :min-next-bid="live.minNextBid"
                                :buy-now-price="auction.buy_now_price"
                            />
                        </div>
                    </template>

                    <div
                        v-if="!ended && auction.buy_now_price"
                        class="flex flex-col gap-2 border-t pt-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p class="text-sm text-muted-foreground">
                            Don't want to wait? Buy it now.
                        </p>
                        <BuyNow
                            v-if="!isGuest && !isSeller"
                            :auction-id="auction.id"
                            :price="auction.buy_now_price"
                            :title="auction.title"
                        />
                        <p v-else class="font-medium tabular-nums">
                            Buy now {{ formatCents(auction.buy_now_price) }}
                        </p>
                    </div>
                </div>

                <div v-if="canEdit" class="flex gap-2">
                    <Button variant="outline" as-child>
                        <Link :href="AuctionController.edit(auction.id)"
                            >Edit</Link
                        >
                    </Button>
                    <Dialog>
                        <DialogTrigger as-child>
                            <Button variant="ghost">Delete</Button>
                        </DialogTrigger>
                        <DialogContent>
                            <Form
                                v-bind="
                                    AuctionController.destroy.form(auction.id)
                                "
                                class="flex flex-col gap-6"
                                v-slot="{ processing }"
                            >
                                <DialogHeader>
                                    <DialogTitle
                                        >Delete this auction?</DialogTitle
                                    >
                                    <DialogDescription>
                                        The listing and its photos are removed.
                                        This can't be undone.
                                    </DialogDescription>
                                </DialogHeader>
                                <DialogFooter class="gap-2">
                                    <DialogClose as-child>
                                        <Button variant="secondary"
                                            >Keep it</Button
                                        >
                                    </DialogClose>
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        :disabled="processing"
                                        >Delete auction</Button
                                    >
                                </DialogFooter>
                            </Form>
                        </DialogContent>
                    </Dialog>
                </div>

                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <template v-for="[term, value] in specs" :key="term">
                        <dt class="text-muted-foreground">{{ term }}</dt>
                        <dd class="font-medium">{{ value }}</dd>
                    </template>
                </dl>
            </section>
        </div>

        <BidHistory
            :bids="live.bids"
            :bid-count="live.bidCount"
            :my-bidder-no="myBidderNo"
            :ended="ended"
        />

        <section class="flex max-w-prose flex-col gap-2">
            <h2 class="text-lg font-semibold">Description</h2>
            <p class="text-sm whitespace-pre-line">{{ auction.description }}</p>
        </section>
    </div>
</template>
