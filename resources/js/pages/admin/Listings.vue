<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ModerationController from '@/actions/App/Http/Controllers/Admin/ModerationController';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import HideListing from '@/components/admin/HideListing.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    title: string;
    seller: string | null;
    ends_at: string;
    closed: boolean;
    hidden_at: string | null;
    hidden_reason: string | null;
    open_reports: number;
};

const props = defineProps<{
    auctions: Paginated<Row>;
    q: string | null;
    hiddenOnly: boolean;
}>();

const search = ref(props.q ?? '');
const hiddenOnly = ref(props.hiddenOnly);

function find() {
    router.get(
        ModerationController.listings.url(),
        {
            ...(search.value ? { q: search.value } : {}),
            ...(hiddenOnly.value ? { hidden: 1 } : {}),
        },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head :title="$t('Listings')" />

    <div class="flex flex-col gap-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('Listings') }}
        </h1>

        <form
            class="flex flex-wrap items-center gap-3"
            role="search"
            @submit.prevent="find"
        >
            <label for="listing-search" class="sr-only">{{
                $t('Search')
            }}</label>
            <Input
                id="listing-search"
                v-model="search"
                class="max-w-sm bg-card"
                :placeholder="$t('Title')"
            />
            <Button type="submit" variant="outline">{{ $t('Search') }}</Button>
            <label class="flex items-center gap-2 text-sm">
                <Checkbox v-model="hiddenOnly" @update:model-value="find" />
                {{ $t('Hidden only') }}
            </label>
        </form>

        <ul class="divide-y rounded-md border bg-card">
            <li
                v-for="a in auctions.data"
                :key="a.id"
                class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center"
            >
                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-2 font-medium">
                        <Link
                            :href="AuctionController.show(a.id)"
                            class="hover:underline"
                            >{{ a.title }}</Link
                        >
                        <Badge v-if="a.hidden_at" variant="destructive">{{
                            $t('Hidden')
                        }}</Badge>
                        <Badge v-else-if="a.closed" variant="secondary">{{
                            $t('Ended')
                        }}</Badge>
                        <Badge v-if="a.open_reports" variant="outline"
                            >{{ a.open_reports }} {{ $t('reports') }}</Badge
                        >
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{ a.seller ?? '—' }}
                    </p>
                    <p v-if="a.hidden_reason" class="text-sm text-danger">
                        {{ a.hidden_reason }}
                    </p>
                </div>
                <HideListing
                    :auction-id="a.id"
                    :hidden="Boolean(a.hidden_at)"
                />
            </li>
        </ul>
        <p v-if="!auctions.data.length" class="text-sm text-muted-foreground">
            {{ $t('No listings found.') }}
        </p>
    </div>
</template>
