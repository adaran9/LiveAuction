<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatCents } from '@/lib/auction';

// The seller may only lower or remove the reserve while the auction runs.
defineProps<{ auctionId: number; reserve: number }>();

const open = ref(false);
</script>

<template>
    <div class="flex flex-col gap-2 text-sm">
        <p class="text-muted-foreground">
            {{ $t('Your reserve:') }} {{ formatCents(reserve) }}
            {{ $t('(hidden from buyers)') }}
            <button
                v-if="!open"
                type="button"
                class="ml-1 font-medium text-brand hover:underline"
                @click="open = true"
            >
                {{ $t('Lower') }}
            </button>
        </p>
        <Form
            v-if="open"
            v-bind="AuctionController.lowerReserve.form(auctionId)"
            :options="{ preserveScroll: true }"
            class="flex flex-col gap-2"
            v-slot="{ errors, processing }"
            @success="open = false"
        >
            <div class="flex flex-wrap items-center gap-2">
                <label for="reserve_price" class="sr-only">{{
                    $t('New reserve ($)')
                }}</label>
                <Input
                    id="reserve_price"
                    name="reserve_price"
                    type="number"
                    min="1"
                    step="1"
                    inputmode="numeric"
                    class="w-40"
                    :placeholder="$t('Empty = no reserve')"
                    :max="reserve / 100 - 1"
                />
                <Button type="submit" size="sm" :disabled="processing">{{
                    $t('Save reserve')
                }}</Button>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    @click="open = false"
                    >{{ $t('Cancel') }}</Button
                >
            </div>
            <InputError :message="errors.reserve_price" />
        </Form>
    </div>
</template>
