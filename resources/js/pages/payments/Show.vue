<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import PaymentController from '@/actions/App/Http/Controllers/PaymentController';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatCents, formatDateTime } from '@/lib/auction';

defineProps<{
    payment: {
        id: number;
        amount: number;
        status: 'pending' | 'paid';
        reference: string | null;
        paid_at: string | null;
        auction: { id: number; title: string; cover: string | null };
    };
}>();
</script>

<template>
    <Head :title="$t('Payment')" />

    <div class="flex max-w-xl flex-col gap-6">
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

        <div class="flex flex-col gap-1 rounded-lg border p-6">
            <div class="flex items-center gap-2 text-sm text-muted-foreground">
                {{ $t('Amount') }}
                <Badge variant="secondary">{{
                    payment.status === 'paid' ? $t('Paid') : $t('To pay')
                }}</Badge>
            </div>
            <p class="text-4xl font-semibold tabular-nums">
                {{ formatCents(payment.amount) }}
            </p>

            <p
                v-if="payment.status === 'paid'"
                class="text-sm text-muted-foreground"
            >
                {{ $t('Paid') }}
                {{ payment.paid_at ? formatDateTime(payment.paid_at) : '' }}
                {{ $t('· Reference') }}
                <span class="font-medium text-foreground">{{
                    payment.reference
                }}</span>
            </p>
            <div v-else class="pt-4">
                <Form
                    v-bind="PaymentController.pay.form(payment.id)"
                    :options="{ preserveScroll: true }"
                    class="flex flex-col gap-3"
                    v-slot="{ errors, processing }"
                >
                    <p class="text-sm text-muted-foreground">
                        {{
                            $t(
                                'Payments are simulated for now: no card is needed and no money is charged.',
                            )
                        }}
                    </p>
                    <div>
                        <Button type="submit" size="lg" :disabled="processing"
                            >{{ $t('Pay') }}
                            {{ formatCents(payment.amount) }}</Button
                        >
                    </div>
                    <InputError :message="errors.payment" />
                </Form>
            </div>
        </div>
    </div>
</template>
