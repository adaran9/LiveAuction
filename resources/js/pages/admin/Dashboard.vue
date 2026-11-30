<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { formatExact } from '@/lib/auction';

const props = defineProps<{
    stats: {
        sold: number;
        volume: number;
        earned: number;
        awaitingPayment: number;
        overdue: number;
        live: number;
        users: number;
        blocked: number;
        openReports: number;
        pendingVerifications: number;
        openDisputes: number;
    };
}>();

// Money first (what the platform did), then activity.
const tiles = computed(() => [
    {
        label: 'Platform earnings',
        value: formatExact(props.stats.earned),
        hint: 'Commissions + auction fees on paid cars',
    },
    {
        label: 'Sales volume',
        value: formatExact(props.stats.volume),
        hint: 'Hammer prices of paid cars',
    },
    { label: 'Cars sold and paid', value: String(props.stats.sold) },
    {
        label: 'Awaiting payment',
        value: String(props.stats.awaitingPayment),
        hint: props.stats.overdue
            ? `${props.stats.overdue} overdue`
            : undefined,
    },
    { label: 'Open disputes', value: String(props.stats.openDisputes) },
    { label: 'Open reports', value: String(props.stats.openReports) },
    {
        label: 'Verification requests',
        value: String(props.stats.pendingVerifications),
    },
    { label: 'Live auctions', value: String(props.stats.live) },
    {
        label: 'Users',
        value: String(props.stats.users),
        hint: props.stats.blocked
            ? `${props.stats.blocked} blocked`
            : undefined,
    },
]);
</script>

<template>
    <Head :title="$t('Admin')" />

    <div class="flex flex-col gap-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('Dashboard') }}
        </h1>
        <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div
                v-for="tile in tiles"
                :key="tile.label"
                class="flex flex-col gap-1 rounded-md border bg-card p-5"
            >
                <dt class="text-sm text-muted-foreground">
                    {{ $t(tile.label) }}
                </dt>
                <dd class="text-2xl font-semibold tabular-nums">
                    {{ tile.value }}
                </dd>
                <dd v-if="tile.hint" class="text-xs text-muted-foreground">
                    {{ $t(tile.hint) }}
                </dd>
            </div>
        </dl>
    </div>
</template>
