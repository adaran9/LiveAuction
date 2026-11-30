<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import VerificationController from '@/actions/App/Http/Controllers/Settings/VerificationController';
import VerifiedBadge from '@/components/auctions/VerifiedBadge.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Seller verification',
                href: VerificationController.edit(),
            },
        ],
    },
});

defineProps<{
    verification: {
        verified: boolean;
        status: string | null;
        note: string | null;
    };
}>();
</script>

<template>
    <Head :title="$t('Seller verification')" />

    <h1 class="sr-only">{{ $t('Seller verification') }}</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="$t('Seller verification')"
            :description="
                $t(
                    'Verified sellers get a badge on every listing, so buyers trust them more.',
                )
            "
        />

        <div
            v-if="verification.verified"
            class="flex items-center gap-2 rounded-md border p-4"
        >
            <VerifiedBadge />
            <span class="text-sm text-muted-foreground">{{
                $t('Your listings show the badge.')
            }}</span>
        </div>

        <p
            v-else-if="verification.status === 'pending'"
            class="rounded-md border p-4 text-sm"
        >
            {{
                $t(
                    'Your request is waiting for review. We usually answer within a day.',
                )
            }}
        </p>

        <template v-else>
            <p
                v-if="verification.status === 'rejected'"
                class="rounded-md border border-danger/40 p-4 text-sm text-danger"
                role="alert"
            >
                {{ $t('Your last request was not approved:') }}
                {{ verification.note }}
            </p>
            <Form
                v-bind="VerificationController.store.form()"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="phone">{{ $t('Phone number') }}</Label>
                    <Input
                        id="phone"
                        name="phone"
                        type="tel"
                        autocomplete="tel"
                        placeholder="+40 722 123 456"
                        required
                    />
                    <InputError :message="errors.phone" />
                </div>
                <div class="grid gap-2">
                    <Label for="company">{{ $t('Company (optional)') }}</Label>
                    <Input
                        id="company"
                        name="company"
                        autocomplete="organization"
                    />
                    <InputError :message="errors.company" />
                </div>
                <div>
                    <Button type="submit" :disabled="processing">{{
                        $t('Request verification')
                    }}</Button>
                </div>
            </Form>
        </template>
    </div>
</template>
