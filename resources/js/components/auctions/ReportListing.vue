<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Flag } from '@lucide/vue';
import { ref } from 'vue';
import ReportController from '@/actions/App/Http/Controllers/ReportController';
import AppSelect from '@/components/AppSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { reportReasons } from '@/lib/reports';

defineProps<{ auctionId: number }>();
const open = ref(false);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <button
                type="button"
                class="inline-flex items-center gap-1.5 self-start text-sm text-muted-foreground hover:text-foreground hover:underline"
            >
                <Flag class="size-3.5" aria-hidden="true" />
                {{ $t('Report listing') }}
            </button>
        </DialogTrigger>
        <DialogContent>
            <Form
                v-bind="ReportController.store.form(auctionId)"
                :options="{ preserveScroll: true }"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <DialogHeader>
                    <DialogTitle>{{ $t('Report this listing') }}</DialogTitle>
                    <DialogDescription>{{
                        $t(
                            'Our team reviews every report. The seller does not see who reported.',
                        )
                    }}</DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <label for="report-reason" class="text-sm font-medium">{{
                        $t('Reason')
                    }}</label>
                    <AppSelect
                        id="report-reason"
                        name="reason"
                        required
                        :placeholder="$t('Choose')"
                        :options="
                            reportReasons.map((r) => ({
                                value: r.value,
                                label: $t(r.label),
                            }))
                        "
                    />
                    <InputError :message="errors.reason" />
                </div>
                <div class="grid gap-2">
                    <label for="report-note" class="text-sm font-medium">{{
                        $t('Details (optional)')
                    }}</label>
                    <textarea
                        id="report-note"
                        name="note"
                        rows="3"
                        maxlength="500"
                        class="rounded-md border border-input bg-transparent px-3 py-2 text-sm focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                    ></textarea>
                </div>
                <DialogFooter>
                    <Button type="submit" :disabled="processing">{{
                        $t('Send report')
                    }}</Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
