<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import PaymentMethodController from '@/actions/App/Http/Controllers/Settings/PaymentMethodController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatExact } from '@/lib/auction';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Payment method',
                href: PaymentMethodController.edit(),
            },
        ],
    },
});

defineProps<{
    billing: {
        card: { brand: string; last4: string } | null;
        guarantee: { amount: number; status: 'held' | 'forfeited' } | null;
        overdue: number;
        blocked: boolean;
    };
}>();
</script>

<template>
    <Head :title="$t('Payment method')" />

    <h1 class="sr-only">{{ $t('Payment method') }}</h1>

    <div class="space-y-8">
        <Heading
            variant="small"
            :title="$t('Payment method')"
            :description="
                $t(
                    'A card on file is needed to bid. Payments are simulated: no money is charged.',
                )
            "
        />

        <p
            v-if="billing.blocked"
            class="rounded-md border border-danger/40 p-4 text-sm text-danger"
            role="alert"
        >
            {{
                $t(
                    'Bidding is blocked: you have :count unpaid cars past their deadline. Pay them to bid again.',
                    { count: String(billing.overdue) },
                )
            }}
        </p>

        <div class="flex flex-col gap-2 text-sm">
            <p class="font-medium">{{ $t('Card on file') }}</p>
            <div v-if="billing.card" class="flex items-center gap-3">
                <span
                    >{{ billing.card.brand }} ····
                    {{ billing.card.last4 }}</span
                >
                <Form
                    v-if="billing.guarantee?.status !== 'held'"
                    v-bind="PaymentMethodController.destroy.form()"
                    v-slot="{ processing }"
                >
                    <Button
                        type="submit"
                        variant="ghost"
                        size="sm"
                        :disabled="processing"
                        >{{ $t('Remove') }}</Button
                    >
                </Form>
            </div>
            <p v-else class="text-muted-foreground">{{ $t('No card yet.') }}</p>
        </div>

        <div class="flex flex-col gap-2 text-sm">
            <p class="font-medium">{{ $t('Bidding guarantee') }}</p>
            <p v-if="!billing.guarantee" class="text-muted-foreground">
                {{
                    $t(
                        'On your first bid we hold the buyer commission on that bid as a guarantee. It covers all your auctions.',
                    )
                }}
            </p>
            <p v-else class="flex items-center gap-2">
                {{ formatExact(billing.guarantee.amount) }}
                <Badge
                    :variant="
                        billing.guarantee.status === 'held'
                            ? 'secondary'
                            : 'destructive'
                    "
                    >{{
                        billing.guarantee.status === 'held'
                            ? $t('Held')
                            : $t('Kept after 3 unpaid cars')
                    }}</Badge
                >
            </p>
        </div>

        <Form
            v-bind="PaymentMethodController.update.form()"
            :options="{ preserveScroll: true }"
            reset-on-success
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
        >
            <p class="font-medium">
                {{ billing.card ? $t('Replace card') : $t('Add a card') }}
            </p>
            <div class="grid gap-2">
                <Label for="card_number">{{ $t('Card number') }}</Label>
                <Input
                    id="card_number"
                    name="card_number"
                    inputmode="numeric"
                    autocomplete="cc-number"
                    placeholder="4242 4242 4242 4242"
                    maxlength="23"
                    required
                />
                <InputError :message="errors.card_number" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="grid gap-2">
                    <Label for="expiry">{{ $t('Expiry (MM/YY)') }}</Label>
                    <Input
                        id="expiry"
                        name="expiry"
                        inputmode="numeric"
                        autocomplete="cc-exp"
                        placeholder="12/29"
                        maxlength="5"
                        required
                    />
                    <InputError :message="errors.expiry" />
                </div>
                <div class="grid gap-2">
                    <Label for="cvc">CVC</Label>
                    <Input
                        id="cvc"
                        name="cvc"
                        inputmode="numeric"
                        autocomplete="cc-csc"
                        placeholder="123"
                        maxlength="4"
                        required
                    />
                    <InputError :message="errors.cvc" />
                </div>
            </div>
            <InputError :message="errors.card" />
            <p class="text-sm text-muted-foreground">
                {{
                    $t(
                        'Test cards: 4242 4242 4242 4242 is approved, 4000 0000 0000 0002 is declined.',
                    )
                }}
            </p>
            <div>
                <Button type="submit" :disabled="processing">{{
                    $t('Save card')
                }}</Button>
            </div>
        </Form>
    </div>
</template>
