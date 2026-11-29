<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';
import { Head, Link } from '@inertiajs/vue3';
import PaymentController from '@/actions/App/Http/Controllers/PaymentController';
import { computed, ref } from 'vue';
import AuctionRow from '@/components/account/AuctionRow.vue';
import { formatCents } from '@/lib/auction';

type Row = {
    id: number;
    title: string;
    cover: string | null;
    current_price: number | null;
    starting_price: number;
    ends_at: string;
    my_bid: number;
    status: 'leading' | 'outbid' | 'won' | 'lost';
    payment?: { id: number; status: 'pending' | 'paid' } | null;
};

const props = defineProps<{ active: Row[]; won: Row[]; lost: Row[] }>();

const tabs = [
    { key: 'active', label: trans('Active') },
    { key: 'won', label: trans('Won') },
    { key: 'lost', label: trans('Lost') },
] as const;

const tab = ref<(typeof tabs)[number]['key']>('active');
const rows = computed(() => props[tab.value]);

const statusLabel: Record<Row['status'], string> = {
    leading: trans('Highest bidder'),
    outbid: trans('Outbid'),
    won: trans('Won'),
    lost: trans('Lost'),
};
const empty = {
    active: trans('No active bids. Find a car and place your first bid.'),
    won: "You haven't won an auction yet.",
    lost: trans('No lost auctions.'),
};
</script>

<template>
    <Head :title="$t('My bids')" />

    <div class="flex max-w-3xl flex-col gap-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('My bids') }}
        </h1>

        <div
            role="tablist"
            :aria-label="$t('Bids')"
            class="flex gap-1 border-b"
        >
            <button
                v-for="t in tabs"
                :key="t.key"
                role="tab"
                type="button"
                :aria-selected="tab === t.key"
                class="-mb-px border-b-2 px-3 py-2 text-sm font-medium focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                :class="
                    tab === t.key
                        ? 'border-foreground'
                        : 'border-transparent text-muted-foreground hover:text-foreground'
                "
                @click="tab = t.key"
            >
                {{ t.label }}
                <span class="tabular-nums">({{ props[t.key].length }})</span>
            </button>
        </div>

        <ul v-if="rows.length" class="divide-y" role="tabpanel">
            <AuctionRow
                v-for="row in rows"
                :id="row.id"
                :key="row.id"
                :title="row.title"
                :cover="row.cover"
                :status="statusLabel[row.status]"
                :ends-at="row.ends_at"
                :ended="tab !== 'active'"
            >
                <template #details>
                    <p class="text-sm tabular-nums">
                        {{ $t('Your highest bid') }}
                        {{ formatCents(row.my_bid) }}
                    </p>
                </template>
                <template #aside>
                    <p class="text-sm font-semibold tabular-nums">
                        {{
                            formatCents(row.current_price ?? row.starting_price)
                        }}
                    </p>
                    <Link
                        v-if="row.payment"
                        :href="PaymentController.show(row.payment.id)"
                        class="text-sm underline underline-offset-4"
                        >{{
                            row.payment.status === 'paid'
                                ? $t('Paid · receipt')
                                : $t('Pay now')
                        }}</Link
                    >
                </template>
            </AuctionRow>
        </ul>
        <p v-else class="text-sm text-muted-foreground" role="tabpanel">
            {{ empty[tab] }}
        </p>
    </div>
</template>
