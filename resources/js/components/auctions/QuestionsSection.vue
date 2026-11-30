<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import QuestionController from '@/actions/App/Http/Controllers/QuestionController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/auction';

// Answered questions are pinned first by the server; nobody's identity is shown.
defineProps<{
    auctionId: number;
    questions: {
        id: number;
        body: string;
        answer: string | null;
        asked_at: string | null;
        answered_at: string | null;
    }[];
    canAsk: boolean;
    isSeller: boolean;
}>();
</script>

<template>
    <section
        class="flex flex-col gap-4 rounded-md border bg-card p-6"
        aria-labelledby="questions"
    >
        <h2 id="questions" class="text-lg font-semibold">
            {{ $t('Questions & answers') }}
            <span class="text-muted-foreground">({{ questions.length }})</span>
        </h2>

        <p v-if="!questions.length" class="text-sm text-muted-foreground">
            {{ $t('No questions yet.') }}
        </p>
        <ul v-else class="flex flex-col divide-y">
            <li
                v-for="q in questions"
                :key="q.id"
                class="flex flex-col gap-2 py-3 text-sm"
            >
                <p class="font-medium whitespace-pre-line">{{ q.body }}</p>
                <div
                    v-if="q.answer"
                    class="rounded-md border-l-2 border-brand bg-muted/40 px-3 py-2"
                >
                    <p class="text-xs font-medium text-muted-foreground">
                        {{ $t('Seller') }} ·
                        {{ q.answered_at ? formatDateTime(q.answered_at) : '' }}
                    </p>
                    <p class="whitespace-pre-line">{{ q.answer }}</p>
                </div>
                <Form
                    v-else-if="isSeller"
                    v-bind="QuestionController.answer.form(q.id)"
                    :options="{ preserveScroll: true }"
                    class="flex flex-col gap-2"
                    v-slot="{ errors, processing }"
                >
                    <label :for="`answer-${q.id}`" class="sr-only">{{
                        $t('Your answer')
                    }}</label>
                    <textarea
                        :id="`answer-${q.id}`"
                        name="answer"
                        rows="2"
                        maxlength="2000"
                        required
                        :placeholder="$t('Your answer (public, final)')"
                        class="rounded-md border border-input bg-transparent px-3 py-2 text-sm focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                    ></textarea>
                    <div>
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="processing"
                            >{{ $t('Publish answer') }}</Button
                        >
                    </div>
                    <InputError :message="errors.answer" />
                </Form>
                <p v-else class="text-xs text-muted-foreground">
                    {{ $t('Waiting for the seller to answer.') }}
                </p>
            </li>
        </ul>

        <Form
            v-if="canAsk"
            v-bind="QuestionController.store.form(auctionId)"
            :options="{ preserveScroll: true }"
            reset-on-success
            class="flex flex-col gap-2 border-t pt-4"
            v-slot="{ errors, processing }"
        >
            <label for="question-body" class="text-sm font-medium">{{
                $t('Ask the seller')
            }}</label>
            <textarea
                id="question-body"
                name="body"
                rows="2"
                maxlength="500"
                required
                :placeholder="
                    $t('Service history, keys, tyres… Your name is not shown.')
                "
                class="rounded-md border border-input bg-transparent px-3 py-2 text-sm focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
            ></textarea>
            <div>
                <Button type="submit" size="sm" :disabled="processing">{{
                    $t('Send question')
                }}</Button>
            </div>
            <InputError :message="errors.body" />
        </Form>
    </section>
</template>
