<script setup lang="ts">
import { getActiveLanguage, trans } from 'laravel-vue-i18n';
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onUnmounted, ref, watch } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import BidForm from '@/components/auctions/BidForm.vue';
import BidHistory from '@/components/auctions/BidHistory.vue';
import PaymentMethodController from '@/actions/App/Http/Controllers/Settings/PaymentMethodController';
import AccountController from '@/actions/App/Http/Controllers/AccountController';
import OfferPanel from '@/components/auctions/OfferPanel.vue';
import DamageReport from '@/components/auctions/DamageReport.vue';
import VinPanel from '@/components/auctions/VinPanel.vue';
import QuestionsSection from '@/components/auctions/QuestionsSection.vue';
import LowerReserve from '@/components/auctions/LowerReserve.vue';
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
import type { Auction, CarOptions, PublicBid, Pricing } from '@/types';

const props = defineProps<{
    auction: Auction;
    canEdit: boolean;
    isSeller: boolean;
    isWinner: boolean;
    ended: boolean;
    serverNow: string;
    options: CarOptions;
    pricing: Pricing;
    questions: InstanceType<typeof QuestionsSection>['$props']['questions'];
    vin: InstanceType<typeof VinPanel>['$props']['decoded'] | null;
    negotiation:
        | InstanceType<typeof OfferPanel>['$props']['negotiation']
        | null;
    billing: {
        card: { brand: string; last4: string } | null;
        overdue: number;
        blocked: boolean;
    } | null;
    bids: PublicBid[];
    bidCount: number;
    minNextBid: number;
    myBidderNo: number | null;
    myMax: number | null;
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
            return trans('Ended without bids');
        }

        return live.reserveMet === false
            ? trans('Reserve not met')
            : trans('Sold for');
    }

    return hasBid ? trans('Current bid') : trans('Starting price');
});
const lockedError = computed(
    () => (page.props.errors as Record<string, string>).auction,
);

const selected = ref(0);
const current = computed(() => props.auction.images[selected.value]);

const specs = computed(() => {
    const a = props.auction;

    return [
        [trans('Make'), a.make],
        [trans('Model'), a.model],
        [trans('Version'), a.variant ?? '—'],
        [
            trans('First registration'),
            new Intl.DateTimeFormat(
                getActiveLanguage() === 'ro' ? 'ro-RO' : 'en-US',
                {
                    month: 'short',
                    year: 'numeric',
                },
            ).format(new Date(a.first_registration)),
        ],
        [trans('Mileage'), formatKm(a.mileage_km)],
        [trans('Fuel'), labelOf(props.options.fuel, a.fuel)],
        [trans('Gearbox'), labelOf(props.options.transmission, a.transmission)],
        [trans('Power'), `${a.power_kw} kW (${horsepower(a.power_kw)} hp)`],
        [trans('Engine'), a.engine_cc ? `${a.engine_cc} cc` : '—'],
        [trans('Body'), labelOf(props.options.body_type, a.body_type)],
        [trans('Color'), a.color],
        [trans('Doors / seats'), `${a.doors} / ${a.seats}`],
        [trans('Damaged'), a.damaged ? trans('Yes') : trans('No')],
        [trans('Location'), a.location],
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
            <section class="flex flex-col gap-4" :aria-label="$t('Photos')">
                <div class="aspect-[4/3] overflow-hidden rounded-lg bg-muted">
                    <img
                        v-if="current"
                        :src="current.url"
                        :alt="
                            $t(':title, photo :n of :total', {
                                title: auction.title,
                                n: String(selected + 1),
                                total: String(auction.images.length),
                            })
                        "
                        class="size-full object-cover"
                    />
                </div>
                <p
                    v-if="current?.credit"
                    class="-mt-2 text-xs text-muted-foreground"
                >
                    {{ $t('Photo:') }}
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
                        :aria-label="
                            $t('Show photo :n', { n: String(index + 1) })
                        "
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

                <div class="flex flex-col gap-1 rounded-md border bg-card p-6">
                    <div class="text-sm text-muted-foreground">
                        {{ priceLabel }}
                        <Badge
                            v-if="!ended && live.reserveMet !== null"
                            variant="secondary"
                            class="ml-2 align-middle"
                            >{{
                                live.reserveMet
                                    ? $t('Reserve met')
                                    : $t('Reserve not met')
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
                        {{ $t('Ends in') }}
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
                        · {{ formatDateTime(live.endsAt) }}
                        {{ $t('· Minimum increment') }}
                        {{ formatCents(auction.min_increment) }}
                    </p>
                    <p v-else class="text-sm text-muted-foreground">
                        {{ $t('Ended') }} {{ formatDateTime(auction.ends_at) }}
                    </p>

                    <div
                        v-if="isWinner"
                        class="flex flex-wrap items-center justify-between gap-2 pt-2"
                    >
                        <p class="font-medium" role="status">
                            {{ $t('You won this auction.') }}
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
                                    ? $t('Paid · receipt')
                                    : $t('Complete payment')
                            }}</Link>
                        </Button>
                    </div>

                    <LowerReserve
                        v-if="isSeller && auction.reserve_price && !ended"
                        :auction-id="auction.id"
                        :reserve="auction.reserve_price"
                    />

                    <template v-if="!ended">
                        <div v-if="isGuest" class="pt-4">
                            <Button
                                as-child
                                size="lg"
                                class="w-full rounded-full bg-brand px-6 text-brand-foreground hover:bg-brand/90 sm:w-auto"
                            >
                                <Link :href="login()">{{
                                    $t('Log in to bid')
                                }}</Link>
                            </Button>
                        </div>
                        <p
                            v-else-if="isSeller"
                            class="pt-2 text-sm text-muted-foreground"
                        >
                            {{ $t('This is your listing.') }}
                        </p>
                        <div v-else class="flex flex-col gap-2 pt-4">
                            <p v-if="iLead" class="font-medium" role="status">
                                {{ $t('You are the highest bidder.') }}
                            </p>
                            <p
                                v-else-if="outbid"
                                class="font-medium"
                                role="status"
                            >
                                {{ $t("You've been outbid.") }}
                            </p>
                            <p
                                v-if="billing?.blocked"
                                class="text-sm text-danger"
                                role="alert"
                            >
                                {{
                                    $t(
                                        'Bidding is blocked: you have :count unpaid cars past their deadline. Pay them to bid again.',
                                        { count: String(billing.overdue) },
                                    )
                                }}
                                <Link
                                    :href="AccountController.bids()"
                                    class="font-medium underline"
                                    >{{ $t('My bids') }}</Link
                                >
                            </p>
                            <p
                                v-else-if="billing && !billing.card"
                                class="text-sm"
                            >
                                {{ $t('Add a payment card to bid.') }}
                                <Link
                                    :href="PaymentMethodController.edit()"
                                    class="font-medium text-brand underline"
                                    >{{ $t('Add a card') }}</Link
                                >
                            </p>
                            <BidForm
                                v-else
                                :auction-id="auction.id"
                                :min-next-bid="live.minNextBid"
                                :buy-now-price="auction.buy_now_price"
                                :pricing="pricing"
                                :country="auction.country"
                                :leading="iLead"
                                :my-max="myMax"
                            />
                        </div>
                    </template>

                    <div
                        v-if="!ended && auction.buy_now_price"
                        class="flex flex-col gap-2 border-t pt-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p class="text-sm text-muted-foreground">
                            {{ $t("Don't want to wait? Buy it now.") }}
                        </p>
                        <BuyNow
                            v-if="!isGuest && !isSeller"
                            :auction-id="auction.id"
                            :price="auction.buy_now_price"
                            :title="auction.title"
                        />
                        <p v-else class="font-medium tabular-nums">
                            {{ $t('Buy now') }}
                            {{ formatCents(auction.buy_now_price) }}
                        </p>
                    </div>
                </div>

                <div v-if="canEdit" class="flex gap-2">
                    <Button variant="outline" as-child>
                        <Link :href="AuctionController.edit(auction.id)">{{
                            $t('Edit')
                        }}</Link>
                    </Button>
                    <Dialog>
                        <DialogTrigger as-child>
                            <Button variant="ghost">{{ $t('Delete') }}</Button>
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
                                    <DialogTitle>{{
                                        $t('Delete this auction?')
                                    }}</DialogTitle>
                                    <DialogDescription>
                                        {{
                                            $t(
                                                "The listing and its photos are removed. This can't be undone.",
                                            )
                                        }}
                                    </DialogDescription>
                                </DialogHeader>
                                <DialogFooter class="gap-2">
                                    <DialogClose as-child>
                                        <Button variant="secondary">{{
                                            $t('Keep it')
                                        }}</Button>
                                    </DialogClose>
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        :disabled="processing"
                                        >{{ $t('Delete auction') }}</Button
                                    >
                                </DialogFooter>
                            </Form>
                        </DialogContent>
                    </Dialog>
                </div>

                <dl
                    class="grid grid-cols-2 gap-x-4 gap-y-3 rounded-md border bg-card p-6 text-sm"
                >
                    <template v-for="[term, value] in specs" :key="term">
                        <dt class="text-muted-foreground">{{ term }}</dt>
                        <dd class="font-medium">{{ value }}</dd>
                    </template>
                </dl>
            </section>
        </div>

        <OfferPanel
            v-if="negotiation"
            :auction-id="auction.id"
            :negotiation="negotiation"
        />

        <BidHistory
            :bids="live.bids"
            :bid-count="live.bidCount"
            :my-bidder-no="myBidderNo"
            :ended="ended"
        />

        <QuestionsSection
            :auction-id="auction.id"
            :questions="questions"
            :can-ask="!isGuest && !isSeller && !ended"
            :is-seller="isSeller"
        />

        <div class="grid gap-6 lg:grid-cols-2">
            <DamageReport :damages="auction.damages ?? []" :options="options" />
            <VinPanel
                v-if="vin && auction.vin"
                :auction-id="auction.id"
                :vin="auction.vin"
                :decoded="vin"
            />
        </div>

        <section class="flex flex-col gap-2 rounded-md border bg-card p-6">
            <h2 class="text-lg font-semibold">{{ $t('Description') }}</h2>
            <p class="text-sm whitespace-pre-line">{{ auction.description }}</p>
        </section>
    </div>
</template>
