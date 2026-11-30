<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import BidController from '@/actions/App/Http/Controllers/BidController';
import { Button } from '@/components/ui/button';
import { formatCents } from '@/lib/auction';

// Opens the checkout; the car is bought only once the card payment is approved there.
defineProps<{ auctionId: number; price: number; title: string }>();
</script>

<template>
    <Button variant="outline" class="w-full sm:w-auto" as-child>
        <Link :href="BidController.checkout(auctionId)">
            {{ $t('Buy now for') }} {{ formatCents(price) }}
        </Link>
    </Button>
</template>
