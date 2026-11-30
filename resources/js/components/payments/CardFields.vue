<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{ errors: Record<string, string | undefined> }>();
</script>

<template>
    <div class="flex flex-col gap-4">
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
        <p class="text-sm text-muted-foreground">
            {{
                $t(
                    'Simulated payment: no money is charged. Test cards: 4242 4242 4242 4242 is approved, 4000 0000 0000 0002 is declined.',
                )
            }}
        </p>
    </div>
</template>
