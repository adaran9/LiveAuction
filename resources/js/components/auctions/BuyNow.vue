<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import BidController from '@/actions/App/Http/Controllers/BidController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { formatCents } from '@/lib/auction';

defineProps<{ auctionId: number; price: number; title: string }>();
</script>

<template>
    <Dialog>
        <DialogTrigger as-child>
            <Button variant="outline" class="w-full sm:w-auto">
                {{ $t('Buy now for') }} {{ formatCents(price) }}
            </Button>
        </DialogTrigger>
        <DialogContent>
            <Form
                v-bind="BidController.buyNow.form(auctionId)"
                :options="{ preserveScroll: true }"
                class="flex flex-col gap-6"
                v-slot="{ errors, processing }"
            >
                <DialogHeader>
                    <DialogTitle>{{ $t('Buy') }} {{ title }}?</DialogTitle>
                    <DialogDescription>
                        {{ $t('You pay') }} {{ formatCents(price) }}
                        {{
                            $t(
                                "and the auction ends now. This can't be undone.",
                            )
                        }}
                    </DialogDescription>
                </DialogHeader>
                <InputError :message="errors.buy_now" />
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary">{{ $t('Cancel') }}</Button>
                    </DialogClose>
                    <Button type="submit" :disabled="processing"
                        >{{ $t('Buy for') }} {{ formatCents(price) }}</Button
                    >
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
