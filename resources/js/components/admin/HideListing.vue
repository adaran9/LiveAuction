<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import ModerationController from '@/actions/App/Http/Controllers/Admin/ModerationController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

// Hide a listing with a reason the seller will see; restore puts it back.
const props = defineProps<{
    auctionId: number;
    hidden: boolean;
    suggestion?: string;
}>();
const open = ref(false);
</script>

<template>
    <Form
        v-if="hidden"
        v-bind="ModerationController.restore.form(auctionId)"
        :options="{ preserveScroll: true }"
        v-slot="{ processing }"
    >
        <Button
            type="submit"
            variant="outline"
            size="sm"
            :disabled="processing"
            >{{ $t('Restore') }}</Button
        >
    </Form>
    <Button
        v-else-if="!open"
        variant="outline"
        size="sm"
        @click="open = true"
        >{{ $t('Hide listing') }}</Button
    >
    <Form
        v-else
        v-bind="ModerationController.hide.form(props.auctionId)"
        :options="{ preserveScroll: true }"
        class="flex flex-col gap-2 sm:w-80"
        v-slot="{ errors, processing }"
        @success="open = false"
    >
        <label :for="`hide-${auctionId}`" class="sr-only">{{
            $t('Reason')
        }}</label>
        <Input
            :id="`hide-${auctionId}`"
            name="reason"
            :default-value="suggestion"
            :placeholder="$t('Reason (the seller sees it)')"
            required
        />
        <div class="flex gap-2">
            <Button
                type="submit"
                variant="destructive"
                size="sm"
                :disabled="processing"
                >{{ $t('Hide') }}</Button
            >
            <Button
                type="button"
                variant="ghost"
                size="sm"
                @click="open = false"
                >{{ $t('Cancel') }}</Button
            >
        </div>
        <InputError :message="errors.reason" />
    </Form>
</template>
