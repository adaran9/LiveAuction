<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed } from 'vue';
import OfferController from '@/actions/App/Http/Controllers/OfferController';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatCents, formatDateTime } from '@/lib/auction';

// The reserve was not met: the seller and the highest bidder can agree on a price for 24 h.
const props = defineProps<{
    auctionId: number;
    negotiation: {
        role: 'seller' | 'buyer';
        endsAt: string;
        open: boolean;
        offers: {
            id: number;
            from_role: 'seller' | 'buyer';
            amount: number;
            status: string;
            created_at: string | null;
        }[];
        canOffer: boolean;
        canRespond: boolean;
        min: number;
        max: number | null;
    };
}>();

const pending = computed(() =>
    props.negotiation.offers.find((o) => o.status === 'pending'),
);
const who = (role: string) =>
    role === props.negotiation.role
        ? 'You'
        : role === 'seller'
          ? 'Seller'
          : 'Highest bidder';
</script>

<template>
    <section
        class="flex flex-col gap-4 rounded-md border bg-card p-6"
        aria-labelledby="negotiation"
    >
        <div class="flex flex-col gap-1">
            <h2 id="negotiation" class="text-lg font-semibold">
                {{ $t('Reserve not met: make a deal') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                <template v-if="negotiation.open"
                    >{{
                        $t(
                            'The seller and the highest bidder can agree on a price until',
                        )
                    }}
                    {{ formatDateTime(negotiation.endsAt) }}.</template
                >
                <template v-else>{{
                    $t('The 24 hours to agree on a price are over.')
                }}</template>
            </p>
        </div>

        <ul
            v-if="negotiation.offers.length"
            class="flex flex-col divide-y text-sm"
        >
            <li
                v-for="o in negotiation.offers"
                :key="o.id"
                class="flex items-center justify-between gap-3 py-2"
            >
                <span>{{ $t(who(o.from_role)) }}</span>
                <span class="flex items-center gap-2 tabular-nums">
                    <span class="font-medium">{{ formatCents(o.amount) }}</span>
                    <Badge variant="secondary">{{ $t(o.status) }}</Badge>
                </span>
            </li>
        </ul>

        <div
            v-if="negotiation.canRespond && pending"
            class="flex flex-wrap items-center gap-2"
        >
            <Form
                v-bind="OfferController.accept.form(pending.id)"
                :options="{ preserveScroll: true }"
                v-slot="{ processing, errors }"
            >
                <Button type="submit" :disabled="processing"
                    >{{ $t('Accept') }}
                    {{ formatCents(pending.amount) }}</Button
                >
                <InputError :message="errors.offer" />
            </Form>
            <Form
                v-bind="OfferController.decline.form(pending.id)"
                :options="{ preserveScroll: true }"
                v-slot="{ processing }"
            >
                <Button
                    type="submit"
                    variant="outline"
                    :disabled="processing"
                    >{{ $t('Decline') }}</Button
                >
            </Form>
        </div>

        <Form
            v-if="negotiation.canOffer"
            v-bind="OfferController.store.form(auctionId)"
            :options="{ preserveScroll: true }"
            reset-on-success
            class="flex flex-col gap-2"
            v-slot="{ errors, processing }"
        >
            <label for="offer_amount" class="text-sm font-medium">{{
                pending ? $t('Counter-offer ($)') : $t('Your offer ($)')
            }}</label>
            <div class="flex flex-wrap gap-2">
                <Input
                    id="offer_amount"
                    name="amount"
                    type="number"
                    inputmode="numeric"
                    step="1"
                    class="w-40 tabular-nums"
                    :min="negotiation.min / 100"
                    :max="
                        negotiation.max === null
                            ? undefined
                            : negotiation.max / 100
                    "
                    required
                />
                <Button type="submit" :disabled="processing">{{
                    pending ? $t('Send counter-offer') : $t('Send offer')
                }}</Button>
            </div>
            <p class="text-sm text-muted-foreground">
                <template v-if="negotiation.max !== null"
                    >{{ $t('Between') }} {{ formatCents(negotiation.min) }}
                    {{ $t('and your reserve') }}
                    {{ formatCents(negotiation.max) }}</template
                >
                <template v-else
                    >{{ $t('At least') }}
                    {{ formatCents(negotiation.min) }}</template
                >
            </p>
            <InputError :message="errors.amount" />
        </Form>
        <p
            v-else-if="negotiation.open && pending"
            class="text-sm text-muted-foreground"
        >
            {{ $t('Waiting for the other side to answer.') }}
        </p>
    </section>
</template>
