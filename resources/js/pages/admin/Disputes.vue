<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import DisputeController from '@/actions/App/Http/Controllers/Admin/DisputeController';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTime, formatExact } from '@/lib/auction';
import { disputeReasonLabel } from '@/lib/reports';

defineProps<{
    disputes: {
        id: number;
        reason: string;
        description: string;
        created_at: string | null;
        amount: number;
        total: number | null;
        auction: { id: number; title: string };
        buyer: string | null;
        seller: string | null;
    }[];
}>();
</script>

<template>
    <Head :title="$t('Disputes')" />

    <div class="flex flex-col gap-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('Disputes') }}
        </h1>

        <p
            v-if="!disputes.length"
            class="rounded-md border bg-card p-6 text-sm text-muted-foreground"
        >
            {{ $t('No open disputes.') }}
        </p>
        <ul v-else class="flex flex-col gap-4">
            <li
                v-for="d in disputes"
                :key="d.id"
                class="flex flex-col gap-3 rounded-md border bg-card p-5"
            >
                <div
                    class="flex flex-wrap items-baseline justify-between gap-2"
                >
                    <Link
                        :href="AuctionController.show(d.auction.id)"
                        class="font-medium hover:underline"
                        >{{ d.auction.title }}</Link
                    >
                    <span class="text-xs text-muted-foreground">{{
                        d.created_at ? formatDateTime(d.created_at) : ''
                    }}</span>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{ $t('Buyer') }}: {{ d.buyer ?? '—' }} ·
                    {{ $t('Seller') }}: {{ d.seller ?? '—' }} · {{ $t('Paid') }}
                    {{ formatExact(d.total ?? d.amount) }}
                </p>
                <p class="text-sm">
                    <span class="font-medium">{{
                        $t(disputeReasonLabel(d.reason))
                    }}</span>
                </p>
                <p class="text-sm whitespace-pre-line">{{ d.description }}</p>
                <Form
                    v-bind="DisputeController.resolve.form(d.id)"
                    :options="{ preserveScroll: true }"
                    class="flex flex-col gap-2 border-t pt-3"
                    v-slot="{ errors, processing }"
                >
                    <label :for="`note-${d.id}`" class="text-sm font-medium">{{
                        $t('Decision note (both sides see it)')
                    }}</label>
                    <Input :id="`note-${d.id}`" name="note" required />
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            name="decision"
                            value="refund"
                            variant="destructive"
                            size="sm"
                            :disabled="processing"
                            >{{ $t('Refund buyer') }}</Button
                        >
                        <Button
                            type="submit"
                            name="decision"
                            value="reject"
                            variant="outline"
                            size="sm"
                            :disabled="processing"
                            >{{ $t('Reject dispute') }}</Button
                        >
                    </div>
                    <InputError :message="errors.note ?? errors.decision" />
                </Form>
            </li>
        </ul>
    </div>
</template>
