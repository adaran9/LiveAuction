<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { useEchoNotification } from '@laravel/echo-vue';
import { Bell } from '@lucide/vue';
import { computed } from 'vue';
import NotificationController from '@/actions/App/Http/Controllers/NotificationController';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatDateTime } from '@/lib/auction';

type BellItem = {
    id: string;
    message: string;
    url: string;
    read: boolean;
    created_at: string | null;
};
type Bell = { unread: number; latest: BellItem[] };

const page = usePage();
const bell = computed(() => page.props.notifications as Bell | null);
const userId = (page.props.auth.user as { id: number } | null)?.id;

// Live: a notification on this user's private channel refreshes the bell (text comes from the
// server, in the reader's language). Browser only; there is no socket during server rendering.
if (typeof window !== 'undefined' && userId !== undefined) {
    useEchoNotification(`App.Models.User.${userId}`, () =>
        router.reload({ only: ['notifications'] }),
    );
}

// Opening the menu marks everything read (the items stay visible until the next visit).
function onOpen(open: boolean) {
    if (open && bell.value && bell.value.unread > 0) {
        router.post(
            NotificationController.markAllRead.url(),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                only: ['notifications'],
            },
        );
    }
}
</script>

<template>
    <DropdownMenu v-if="bell" @update:open="onOpen">
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="relative"
                :aria-label="
                    bell.unread
                        ? $t('Notifications, :count unread', {
                              count: String(bell.unread),
                          })
                        : $t('Notifications')
                "
            >
                <Bell />
                <span
                    v-if="bell.unread"
                    class="absolute -top-0.5 -right-0.5 flex min-w-4 items-center justify-center rounded-full bg-foreground px-1 text-xs font-semibold text-background tabular-nums"
                    aria-hidden="true"
                    >{{ bell.unread > 9 ? '9+' : bell.unread }}</span
                >
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-80">
            <DropdownMenuLabel>{{ $t('Notifications') }}</DropdownMenuLabel>
            <DropdownMenuSeparator />
            <p
                v-if="!bell.latest.length"
                class="px-2 py-4 text-sm text-muted-foreground"
            >
                {{ $t('No notifications yet.') }}
            </p>
            <DropdownMenuItem
                v-for="item in bell.latest"
                :key="item.id"
                :as-child="true"
            >
                <Link
                    :href="item.url"
                    class="flex w-full cursor-pointer flex-col items-start gap-0.5"
                >
                    <span
                        class="text-sm"
                        :class="
                            item.read ? 'text-muted-foreground' : 'font-medium'
                        "
                        >{{ item.message }}</span
                    >
                    <span
                        v-if="item.created_at"
                        class="text-xs text-muted-foreground"
                        >{{ formatDateTime(item.created_at) }}</span
                    >
                </Link>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
