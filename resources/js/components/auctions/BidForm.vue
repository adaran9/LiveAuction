<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import BidController from '@/actions/App/Http/Controllers/BidController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PriceBreakdown from '@/components/payments/PriceBreakdown.vue';
import { formatCents } from '@/lib/auction';
import type { Pricing } from '@/types';

const props = defineProps<{
    auctionId: number;
    minNextBid: number;
    buyNowPrice: number | null;
    pricing: Pricing;
    country: string | null;
}>();

// Only for the estimate under the box; the destination is chosen again when paying.
const destination = ref(props.country ?? 'RO');

// The form works in whole dollars; the server converts to cents.
const amount = ref(props.minNextBid / 100);

// A higher bid from someone else raises the minimum; never leave a stale amount in the box.
watch(
    () => props.minNextBid,
    (min) => {
        if (amount.value < min / 100) {
            amount.value = min / 100;
        }
    },
);
</script>

<template>
    <Form
        v-bind="BidController.store.form(auctionId)"
        :options="{ preserveScroll: true }"
        class="flex flex-col gap-2"
        v-slot="{ errors, processing }"
    >
        <Label for="amount">{{ $t('Your bid ($)') }}</Label>
        <div class="flex gap-2">
            <Input
                id="amount"
                v-model="amount"
                name="amount"
                type="number"
                :min="minNextBid / 100"
                :max="buyNowPrice ? buyNowPrice / 100 - 1 : undefined"
                step="1"
                inputmode="numeric"
                class="h-10 tabular-nums"
                required
            />
            <Button
                type="submit"
                size="lg"
                class="rounded-full bg-brand px-6 text-brand-foreground hover:bg-brand/90"
                :disabled="processing"
                >{{ $t('Place bid') }}</Button
            >
        </div>
        <p class="text-sm text-muted-foreground">
            {{ $t('Minimum') }} {{ formatCents(minNextBid) }}
        </p>
        <InputError :message="errors.amount" />
        <div class="mt-2 rounded-md border bg-muted/40 p-4">
            <PriceBreakdown
                v-model:destination="destination"
                :pricing="pricing"
                :price="Math.max(0, Math.round(Number(amount) || 0)) * 100"
                :from="country"
                estimate
            />
        </div>
    </Form>
</template>
