<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import ModerationController from '@/actions/App/Http/Controllers/Admin/ModerationController';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import HideListing from '@/components/admin/HideListing.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/auction';
import { reasonLabel } from '@/lib/reports';

defineProps<{
    reports: {
        id: number;
        reason: string;
        note: string | null;
        created_at: string | null;
        auction: { id: number; title: string; hidden: boolean };
    }[];
}>();
</script>

<template>
    <Head :title="$t('Reports')" />

    <div class="flex flex-col gap-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('Reports') }}
        </h1>

        <p
            v-if="!reports.length"
            class="rounded-md border bg-card p-6 text-sm text-muted-foreground"
        >
            {{ $t('No open reports. All clear.') }}
        </p>
        <ul v-else class="divide-y rounded-md border bg-card">
            <li
                v-for="r in reports"
                :key="r.id"
                class="flex flex-col gap-3 p-4"
            >
                <div
                    class="flex flex-wrap items-baseline justify-between gap-2"
                >
                    <Link
                        :href="AuctionController.show(r.auction.id)"
                        class="font-medium hover:underline"
                        >{{ r.auction.title }}</Link
                    >
                    <span class="text-xs text-muted-foreground">{{
                        r.created_at ? formatDateTime(r.created_at) : ''
                    }}</span>
                </div>
                <p class="text-sm">
                    <span class="font-medium">{{
                        $t(reasonLabel(r.reason))
                    }}</span>
                    <template v-if="r.note"> · {{ r.note }}</template>
                </p>
                <div class="flex flex-wrap gap-2">
                    <Form
                        v-bind="ModerationController.dismiss.form(r.id)"
                        :options="{ preserveScroll: true }"
                        v-slot="{ processing }"
                    >
                        <Button
                            type="submit"
                            variant="ghost"
                            size="sm"
                            :disabled="processing"
                            >{{ $t('Dismiss') }}</Button
                        >
                    </Form>
                    <HideListing
                        :auction-id="r.auction.id"
                        :hidden="r.auction.hidden"
                        :suggestion="$t(reasonLabel(r.reason))"
                    />
                </div>
            </li>
        </ul>
    </div>
</template>
