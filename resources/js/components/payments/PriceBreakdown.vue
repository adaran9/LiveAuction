<script setup lang="ts">
import { computed } from 'vue';
import AppSelect from '@/components/AppSelect.vue';
import { formatExact as formatCents } from '@/lib/auction';
import { breakdown } from '@/lib/fees';
import type { Pricing } from '@/types';

// Price + buyer costs for a delivery country. Inside a form, `name` submits the destination.
const props = defineProps<{
    pricing: Pricing;
    price: number;
    from: string | null;
    name?: string;
    estimate?: boolean;
}>();

const destination = defineModel<string>('destination', { required: true });

const countries = computed(() =>
    Object.entries(props.pricing.countries).map(([value, label]) => ({
        value,
        label,
    })),
);
const b = computed(() =>
    breakdown(props.pricing.fees, props.price, props.from, destination.value),
);
const commissionPercent = computed(
    () => props.pricing.fees.commission_bp / 100,
);
const vatPercent = computed(() => props.pricing.fees.vat_bp / 100);
</script>

<template>
    <div class="flex flex-col gap-3 text-sm">
        <div class="grid gap-2">
            <label for="destination_country" class="font-medium">{{
                $t('Deliver to')
            }}</label>
            <AppSelect
                id="destination_country"
                v-model="destination"
                :name="name"
                :options="countries.map((c) => ({ ...c, label: $t(c.label) }))"
            />
        </div>
        <dl class="grid grid-cols-[1fr_auto] gap-x-4 gap-y-1.5 tabular-nums">
            <dt class="text-muted-foreground">{{ $t('Car price') }}</dt>
            <dd class="text-right">{{ formatCents(b.price) }}</dd>
            <dt class="text-muted-foreground">
                {{ $t('Buyer commission') }} ({{ commissionPercent }}%)
            </dt>
            <dd class="text-right">{{ formatCents(b.commission) }}</dd>
            <dt class="text-muted-foreground">{{ $t('Auction fee') }}</dt>
            <dd class="text-right">{{ formatCents(b.auction_fee) }}</dd>
            <dt class="text-muted-foreground">
                <template v-if="b.vat > 0"
                    >{{ $t('VAT') }} {{ vatPercent }}%
                    {{ $t('on commission and fee') }}</template
                >
                <template v-else>{{
                    $t('VAT (export outside the EU)')
                }}</template>
            </dt>
            <dd class="text-right">{{ formatCents(b.vat) }}</dd>
            <dt class="text-muted-foreground">{{ $t('Transport') }}</dt>
            <dd class="text-right">{{ formatCents(b.transport) }}</dd>
            <dt class="border-t pt-2 font-semibold">
                {{ estimate ? $t('Estimated total') : $t('Total to pay') }}
            </dt>
            <dd class="border-t pt-2 text-right font-semibold">
                {{ formatCents(b.total) }}
            </dd>
        </dl>
    </div>
</template>
