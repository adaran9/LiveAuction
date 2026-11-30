<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import BidController from '@/actions/App/Http/Controllers/BidController';
import InputError from '@/components/InputError.vue';
import CardFields from '@/components/payments/CardFields.vue';
import PriceBreakdown from '@/components/payments/PriceBreakdown.vue';
import { Button } from '@/components/ui/button';
import { formatExact as formatCents } from '@/lib/auction';
import { breakdown } from '@/lib/fees';
import type { Pricing } from '@/types';

// Nothing is reserved here: the car is bought only when the card payment is approved.
const props = defineProps<{
    auction: {
        id: number;
        title: string;
        cover: string | null;
        buy_now_price: number | null;
        country: string | null;
    };
    unavailable: string | null;
    pricing: Pricing;
}>();

const destination = ref(props.auction.country ?? 'RO');
const total = computed(
    () =>
        breakdown(
            props.pricing.fees,
            props.auction.buy_now_price ?? 0,
            props.auction.country,
            destination.value,
        ).total,
);
</script>

<template>
    <Head :title="$t('Buy now')" />

    <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('Buy now') }}
        </h1>

        <div class="flex flex-col gap-6 rounded-md border bg-card p-6 sm:p-8">
            <div class="flex items-center gap-4">
                <div
                    class="aspect-[4/3] w-28 shrink-0 overflow-hidden rounded-md bg-muted"
                >
                    <img
                        v-if="auction.cover"
                        :src="auction.cover"
                        alt=""
                        class="size-full object-cover"
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <Link
                        :href="AuctionController.show(auction.id)"
                        class="font-medium hover:underline"
                        >{{ auction.title }}</Link
                    >
                    <p
                        v-if="auction.buy_now_price"
                        class="text-2xl font-semibold tabular-nums"
                    >
                        {{ formatCents(auction.buy_now_price) }}
                    </p>
                </div>
            </div>

            <div v-if="unavailable" class="flex flex-col gap-4 border-t pt-6">
                <p class="text-danger">{{ $t(unavailable) }}</p>
                <div>
                    <Button variant="outline" as-child>
                        <Link :href="AuctionController.show(auction.id)">{{
                            $t('Back to the car')
                        }}</Link>
                    </Button>
                </div>
            </div>

            <Form
                v-else
                v-bind="BidController.buyNow.form(auction.id)"
                :options="{ preserveScroll: true }"
                class="flex flex-col gap-6 border-t pt-6"
                v-slot="{ errors, processing }"
            >
                <input
                    type="hidden"
                    name="price"
                    :value="(auction.buy_now_price ?? 0) / 100"
                />
                <p class="text-sm text-muted-foreground">
                    {{
                        $t(
                            'The auction ends and the car is yours only when the payment is approved. If it is declined, nothing changes.',
                        )
                    }}
                </p>
                <PriceBreakdown
                    v-model:destination="destination"
                    name="destination_country"
                    :pricing="pricing"
                    :price="auction.buy_now_price ?? 0"
                    :from="auction.country"
                />
                <InputError :message="errors.destination_country" />
                <CardFields :errors="errors" />
                <InputError :message="errors.buy_now" />
                <div class="flex flex-wrap gap-3">
                    <Button type="submit" size="lg" :disabled="processing">
                        {{ $t('Pay and buy for') }}
                        {{ formatCents(total) }}
                    </Button>
                    <Button variant="ghost" size="lg" as-child>
                        <Link :href="AuctionController.show(auction.id)">{{
                            $t('Cancel')
                        }}</Link>
                    </Button>
                </div>
            </Form>
        </div>
    </div>
</template>
