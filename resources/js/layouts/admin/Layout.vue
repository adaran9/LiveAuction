<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    BadgeCheck,
    Car,
    Flag,
    LayoutDashboard,
    Scale,
    Users,
} from '@lucide/vue';
import AdminDisputeController from '@/actions/App/Http/Controllers/Admin/DisputeController';
import VerificationController from '@/actions/App/Http/Controllers/Admin/VerificationController';
import ModerationController from '@/actions/App/Http/Controllers/Admin/ModerationController';
import DashboardController from '@/actions/App/Http/Controllers/Admin/DashboardController';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import { Button } from '@/components/ui/button';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';

// Back office shell: section menu on the left, the page in a card on the right.
const items = [
    {
        title: 'Dashboard',
        href: DashboardController(),
        icon: LayoutDashboard,
        exact: true,
    },
    {
        title: 'Listings',
        href: ModerationController.listings(),
        icon: Car,
        exact: false,
    },
    {
        title: 'Reports',
        href: ModerationController.reports(),
        icon: Flag,
        exact: false,
    },
    {
        title: 'Seller verification',
        href: VerificationController.index(),
        icon: BadgeCheck,
        exact: false,
    },
    {
        title: 'Disputes',
        href: AdminDisputeController.index(),
        icon: Scale,
        exact: false,
    },
    { title: 'Users', href: UserController.index(), icon: Users, exact: false },
];

const { isCurrentUrl } = useCurrentUrl();
</script>

<template>
    <div class="flex flex-col gap-6 lg:flex-row lg:gap-10">
        <aside class="lg:w-52 lg:shrink-0">
            <p
                class="mb-3 text-sm font-semibold tracking-wide text-muted-foreground uppercase"
            >
                {{ $t('Admin') }}
            </p>
            <nav
                class="flex gap-1 overflow-x-auto lg:flex-col"
                :aria-label="$t('Admin')"
            >
                <Button
                    v-for="item in items"
                    :key="toUrl(item.href)"
                    variant="ghost"
                    class="shrink-0 justify-start"
                    :class="{
                        'bg-muted': isCurrentUrl(
                            item.href,
                            undefined,
                            !item.exact,
                        ),
                    }"
                    as-child
                >
                    <Link :href="item.href">
                        <component :is="item.icon" class="size-4" />
                        {{ $t(item.title) }}
                    </Link>
                </Button>
            </nav>
        </aside>
        <div class="min-w-0 flex-1">
            <slot />
        </div>
    </div>
</template>
