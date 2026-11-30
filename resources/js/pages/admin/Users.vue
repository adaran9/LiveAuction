<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import InputError from '@/components/InputError.vue';
import VerifiedBadge from '@/components/auctions/VerifiedBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/auction';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    blocked_at: string | null;
    blocked_reason: string | null;
    verified: boolean;
    created_at: string | null;
};

const props = defineProps<{ users: Paginated<Row>; q: string | null }>();

const search = ref(props.q ?? '');
const blocking = ref<number | null>(null);

function find() {
    router.get(
        UserController.index.url(),
        search.value ? { q: search.value } : {},
        {
            preserveState: true,
            replace: true,
        },
    );
}
</script>

<template>
    <Head :title="$t('Users')" />

    <div class="flex flex-col gap-6">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $t('Users') }}</h1>

        <form class="flex gap-2" role="search" @submit.prevent="find">
            <label for="user-search" class="sr-only">{{ $t('Search') }}</label>
            <Input
                id="user-search"
                v-model="search"
                class="max-w-sm bg-card"
                :placeholder="$t('Name or email')"
            />
            <Button type="submit" variant="outline">{{ $t('Search') }}</Button>
        </form>

        <ul class="divide-y rounded-md border bg-card">
            <li
                v-for="u in users.data"
                :key="u.id"
                class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center"
            >
                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-2 font-medium">
                        {{ u.name }}
                        <Badge v-if="u.is_admin" variant="secondary">{{
                            $t('Admin')
                        }}</Badge>
                        <Badge v-if="u.blocked_at" variant="destructive">{{
                            $t('Blocked')
                        }}</Badge>
                        <VerifiedBadge v-if="u.verified" />
                    </p>
                    <p class="truncate text-sm text-muted-foreground">
                        {{ u.email }}
                    </p>
                    <p v-if="u.blocked_at" class="text-sm text-danger">
                        {{ formatDateTime(u.blocked_at) }} ·
                        {{ u.blocked_reason }}
                    </p>
                </div>
                <template v-if="!u.is_admin">
                    <Form
                        v-if="u.blocked_at"
                        v-bind="UserController.unblock.form(u.id)"
                        :options="{ preserveScroll: true }"
                        v-slot="{ processing }"
                    >
                        <Button
                            type="submit"
                            variant="outline"
                            size="sm"
                            :disabled="processing"
                            >{{ $t('Unblock') }}</Button
                        >
                    </Form>
                    <Button
                        v-else-if="blocking !== u.id"
                        variant="outline"
                        size="sm"
                        @click="blocking = u.id"
                        >{{ $t('Block') }}</Button
                    >
                    <Form
                        v-else
                        v-bind="UserController.block.form(u.id)"
                        :options="{ preserveScroll: true }"
                        class="flex flex-col gap-2 sm:w-80"
                        v-slot="{ errors, processing }"
                        @success="blocking = null"
                    >
                        <label :for="`reason-${u.id}`" class="sr-only">{{
                            $t('Reason')
                        }}</label>
                        <Input
                            :id="`reason-${u.id}`"
                            name="reason"
                            :placeholder="$t('Reason (shown to admins)')"
                            required
                        />
                        <div class="flex gap-2">
                            <Button
                                type="submit"
                                variant="destructive"
                                size="sm"
                                :disabled="processing"
                                >{{ $t('Block user') }}</Button
                            >
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="blocking = null"
                                >{{ $t('Cancel') }}</Button
                            >
                        </div>
                        <InputError :message="errors.reason ?? errors.user" />
                    </Form>
                </template>
            </li>
        </ul>
        <p v-if="!users.data.length" class="text-sm text-muted-foreground">
            {{ $t('No users found.') }}
        </p>
    </div>
</template>
