<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import PaymentController from '@/actions/App/Http/Controllers/PaymentController';
import InputError from '@/components/InputError.vue';
import CardFields from '@/components/payments/CardFields.vue';
import PriceBreakdown from '@/components/payments/PriceBreakdown.vue';
import DisputeBox from '@/components/payments/DisputeBox.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatExact as formatCents, formatDateTime } from '@/lib/auction';
import { breakdown } from '@/lib/fees';
import type { Pricing } from '@/types';

type Charged = {
    commission: number;
    auction_fee: number;
    vat: number;
    transport: number;
    destination_country: string;
    total: number;
};

const props = defineProps<{
    payment: {
        id: number;
        amount: number;
        status: 'pending' | 'paid' | 'refunded';
        reference: string | null;
        paid_at: string | null;
        due_at: string | null;
        country: string | null;
        breakdown: Charged | null;
        auction: { id: number; title: string; cover: string | null };
    };
    pricing: Pricing;
    dispute: {
        status: 'open' | 'refunded' | 'rejected' | null;
        reason: string | null;
        resolution_note: string | null;
        canOpen: boolean;
    };
}>();

const destination = ref(props.payment.country ?? 'RO');
// Paid: what was charged. Pending: the live total for the chosen destination.
const total = computed(
    () =>
        props.payment.breakdown?.total ??
        breakdown(
            props.pricing.fees,
            props.payment.amount,
            props.payment.country,
            destination.value,
        ).total,
);
</script>

<template>
    <Head :title="$t('Payment')" />

    <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('Payment') }}
        </h1>

        <div class="flex items-center gap-4">
            <div
                class="aspect-[4/3] w-28 shrink-0 overflow-hidden rounded-md bg-muted"
            >
                <img
                    v-if="payment.auction.cover"
                    :src="payment.auction.cover"
                    alt=""
                    class="size-full object-cover"
                />
            </div>
            <Link
                :href="AuctionController.show(payment.auction.id)"
                class="font-medium hover:underline"
                >{{ payment.auction.title }}</Link
            >
        </div>

        <div class="flex flex-col gap-1 rounded-md border bg-card p-6">
            <div class="flex items-center gap-2 text-sm text-muted-foreground">
                {{ $t('Amount') }}
                <Badge variant="secondary">{{
                    payment.status === 'paid'
                        ? $t('Paid')
                        : payment.status === 'refunded'
                          ? $t('Refunded')
                          : $t('To pay')
                }}</Badge>
            </div>
            <p class="text-4xl font-semibold tabular-nums">
                {{ formatCents(total) }}
            </p>

            <dl
                v-if="payment.breakdown"
                class="mt-3 grid grid-cols-[1fr_auto] gap-x-4 gap-y-1.5 text-sm tabular-nums"
            >
                <dt class="text-muted-foreground">{{ $t('Car price') }}</dt>
                <dd class="text-right">{{ formatCents(payment.amount) }}</dd>
                <dt class="text-muted-foreground">
                    {{ $t('Buyer commission') }}
                </dt>
                <dd class="text-right">
                    {{ formatCents(payment.breakdown.commission) }}
                </dd>
                <dt class="text-muted-foreground">{{ $t('Auction fee') }}</dt>
                <dd class="text-right">
                    {{ formatCents(payment.breakdown.auction_fee) }}
                </dd>
                <dt class="text-muted-foreground">{{ $t('VAT') }}</dt>
                <dd class="text-right">
                    {{ formatCents(payment.breakdown.vat) }}
                </dd>
                <dt class="text-muted-foreground">
                    {{ $t('Transport to') }}
                    {{
                        $t(
                            pricing.countries[
                                payment.breakdown.destination_country
                            ] ?? payment.breakdown.destination_country,
                        )
                    }}
                </dt>
                <dd class="text-right">
                    {{ formatCents(payment.breakdown.transport) }}
                </dd>
            </dl>

            <p v-if="payment.status === 'refunded'" class="text-sm font-medium">
                {{
                    $t(
                        'Refunded after a dispute. The money was returned to your card.',
                    )
                }}
            </p>
            <p
                v-if="payment.status !== 'pending'"
                class="text-sm text-muted-foreground"
            >
                {{ $t('Paid') }}
                {{ payment.paid_at ? formatDateTime(payment.paid_at) : '' }}
                {{ $t('· Reference') }}
                <span class="font-medium text-foreground">{{
                    payment.reference
                }}</span>
            </p>
            <p
                v-if="payment.status === 'pending' && payment.due_at"
                class="text-sm"
                :class="
                    new Date(payment.due_at) < new Date()
                        ? 'font-medium text-danger'
                        : 'text-muted-foreground'
                "
            >
                {{
                    new Date(payment.due_at) < new Date()
                        ? $t('Overdue since')
                        : $t('Pay by')
                }}
                {{ formatDateTime(payment.due_at) }}
            </p>
            <div v-if="payment.status === 'pending'" class="pt-4">
                <Form
                    v-bind="PaymentController.pay.form(payment.id)"
                    :options="{ preserveScroll: true }"
                    class="flex flex-col gap-3"
                    v-slot="{ errors, processing }"
                >
                    <PriceBreakdown
                        v-model:destination="destination"
                        name="destination_country"
                        :pricing="pricing"
                        :price="payment.amount"
                        :from="payment.country"
                    />
                    <InputError :message="errors.destination_country" />
                    <CardFields :errors="errors" />
                    <div>
                        <Button type="submit" size="lg" :disabled="processing"
                            >{{ $t('Pay') }} {{ formatCents(total) }}</Button
                        >
                    </div>
                    <InputError :message="errors.payment" />
                </Form>
            </div>
        </div>

        <DisputeBox :payment-id="payment.id" :dispute="dispute" />
    </div>
</template>
