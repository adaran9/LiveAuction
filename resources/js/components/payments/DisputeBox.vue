<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import DisputeController from '@/actions/App/Http/Controllers/DisputeController';
import AppSelect from '@/components/AppSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { disputeReasons, disputeReasonLabel } from '@/lib/reports';

// After paying, the buyer has 7 days to report a problem; an admin decides.
defineProps<{
    paymentId: number;
    dispute: {
        status: 'open' | 'refunded' | 'rejected' | null;
        reason: string | null;
        resolution_note: string | null;
        canOpen: boolean;
    };
}>();

const open = ref(false);
</script>

<template>
    <section
        v-if="dispute.status || dispute.canOpen"
        class="flex flex-col gap-3 rounded-md border bg-card p-6"
        aria-labelledby="dispute"
    >
        <h2 id="dispute" class="font-semibold">
            {{ $t('Problem with the car?') }}
        </h2>

        <template v-if="dispute.status">
            <p class="text-sm">
                <span class="font-medium">{{
                    $t(disputeReasonLabel(dispute.reason ?? ''))
                }}</span>
                ·
                {{
                    dispute.status === 'open'
                        ? $t('Our team is reviewing your dispute.')
                        : dispute.status === 'refunded'
                          ? $t('Resolved with a refund.')
                          : $t('Closed without a refund.')
                }}
            </p>
            <p
                v-if="dispute.resolution_note"
                class="text-sm text-muted-foreground"
            >
                {{ dispute.resolution_note }}
            </p>
        </template>

        <template v-else>
            <p class="text-sm text-muted-foreground">
                {{
                    $t(
                        'You can open a dispute within 7 days of paying. Our team reviews it and can refund you.',
                    )
                }}
            </p>
            <Button
                v-if="!open"
                variant="outline"
                class="self-start"
                @click="open = true"
                >{{ $t('Open a dispute') }}</Button
            >
            <Form
                v-else
                v-bind="DisputeController.store.form(paymentId)"
                :options="{ preserveScroll: true }"
                class="flex flex-col gap-3"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <label for="dispute-reason" class="text-sm font-medium">{{
                        $t('What went wrong?')
                    }}</label>
                    <AppSelect
                        id="dispute-reason"
                        name="reason"
                        required
                        :placeholder="$t('Choose')"
                        :options="
                            disputeReasons.map((r) => ({
                                value: r.value,
                                label: $t(r.label),
                            }))
                        "
                    />
                    <InputError :message="errors.reason" />
                </div>
                <div class="grid gap-2">
                    <label
                        for="dispute-description"
                        class="text-sm font-medium"
                        >{{ $t('Describe the problem') }}</label
                    >
                    <textarea
                        id="dispute-description"
                        name="description"
                        rows="4"
                        minlength="10"
                        maxlength="2000"
                        required
                        class="rounded-md border border-input bg-transparent px-3 py-2 text-sm focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                    ></textarea>
                    <InputError :message="errors.description" />
                </div>
                <div class="flex gap-2">
                    <Button type="submit" :disabled="processing">{{
                        $t('Send dispute')
                    }}</Button>
                    <Button
                        type="button"
                        variant="ghost"
                        @click="open = false"
                        >{{ $t('Cancel') }}</Button
                    >
                </div>
            </Form>
        </template>
    </section>
</template>
