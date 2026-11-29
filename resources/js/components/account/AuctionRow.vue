<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import { Badge } from '@/components/ui/badge';
import { formatDateTime } from '@/lib/auction';

defineProps<{
    id: number;
    title: string;
    cover: string | null;
    status: string;
    endsAt: string;
    ended?: boolean;
}>();
</script>

<template>
    <li class="flex items-center gap-4 py-4">
        <Link
            :href="AuctionController.show(id)"
            class="aspect-[4/3] w-24 shrink-0 overflow-hidden rounded-md bg-muted"
            tabindex="-1"
            aria-hidden="true"
        >
            <img
                v-if="cover"
                :src="cover"
                alt=""
                class="size-full object-cover"
            />
        </Link>
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <Link
                :href="AuctionController.show(id)"
                class="truncate font-medium hover:underline"
                >{{ title }}</Link
            >
            <p class="text-sm text-muted-foreground">
                {{ ended ? $t('Ended') : $t('Ends') }}
                {{ formatDateTime(endsAt) }}
            </p>
            <slot name="details" />
        </div>
        <div class="flex flex-col items-end gap-2 text-right">
            <Badge variant="secondary">{{ status }}</Badge>
            <slot name="aside" />
        </div>
    </li>
</template>
