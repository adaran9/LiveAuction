<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import VerificationController from '@/actions/App/Http/Controllers/Admin/VerificationController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/auction';

defineProps<{
    requests: {
        id: number;
        phone: string;
        company: string | null;
        created_at: string | null;
        user: { id: number; name: string; email: string };
    }[];
}>();

const rejecting = ref<number | null>(null);
</script>

<template>
    <Head :title="$t('Seller verification')" />

    <div class="flex flex-col gap-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('Seller verification') }}
        </h1>

        <p
            v-if="!requests.length"
            class="rounded-md border bg-card p-6 text-sm text-muted-foreground"
        >
            {{ $t('No requests waiting.') }}
        </p>
        <ul v-else class="divide-y rounded-md border bg-card">
            <li
                v-for="r in requests"
                :key="r.id"
                class="flex flex-col gap-3 p-4 sm:flex-row sm:items-start"
            >
                <div class="min-w-0 flex-1 text-sm">
                    <p class="font-medium">
                        {{ r.user.name }}
                        <span class="font-normal text-muted-foreground"
                            >· {{ r.user.email }}</span
                        >
                    </p>
                    <p>
                        {{ r.phone
                        }}<template v-if="r.company">
                            · {{ r.company }}</template
                        >
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ r.created_at ? formatDateTime(r.created_at) : '' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-start gap-2">
                    <Form
                        v-bind="VerificationController.approve.form(r.id)"
                        :options="{ preserveScroll: true }"
                        v-slot="{ processing }"
                    >
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="processing"
                            >{{ $t('Approve') }}</Button
                        >
                    </Form>
                    <Button
                        v-if="rejecting !== r.id"
                        variant="outline"
                        size="sm"
                        @click="rejecting = r.id"
                        >{{ $t('Reject') }}</Button
                    >
                    <Form
                        v-else
                        v-bind="VerificationController.reject.form(r.id)"
                        :options="{ preserveScroll: true }"
                        class="flex flex-col gap-2 sm:w-72"
                        v-slot="{ errors, processing }"
                        @success="rejecting = null"
                    >
                        <label :for="`note-${r.id}`" class="sr-only">{{
                            $t('Reason')
                        }}</label>
                        <Input
                            :id="`note-${r.id}`"
                            name="note"
                            :placeholder="$t('Reason (the seller sees it)')"
                            required
                        />
                        <div class="flex gap-2">
                            <Button
                                type="submit"
                                variant="destructive"
                                size="sm"
                                :disabled="processing"
                                >{{ $t('Reject') }}</Button
                            >
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="rejecting = null"
                                >{{ $t('Cancel') }}</Button
                            >
                        </div>
                        <InputError :message="errors.note" />
                    </Form>
                </div>
            </li>
        </ul>
    </div>
</template>
