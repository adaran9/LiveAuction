<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Bookmark } from '@lucide/vue';
import WatchController from '@/actions/App/Http/Controllers/WatchController';
import { Button } from '@/components/ui/button';

defineProps<{ auctionId: number; watching: boolean }>();
</script>

<template>
    <Form
        v-bind="WatchController.store.form(auctionId)"
        :options="{ preserveScroll: true }"
        v-slot="{ processing }"
    >
        <Button
            type="submit"
            variant="outline"
            :aria-pressed="watching"
            :disabled="processing"
        >
            <Bookmark :class="watching ? 'fill-current' : ''" />
            {{ watching ? $t('Watching') : $t('Watch') }}
        </Button>
    </Form>
</template>
