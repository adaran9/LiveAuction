<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AccountController from '@/actions/App/Http/Controllers/AccountController';
import ResultsController from '@/actions/App/Http/Controllers/ResultsController';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import AppLogo from '@/components/AppLogo.vue';
import NotificationBell from '@/components/NotificationBell.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { getInitials } from '@/composables/useInitials';
import { toUrl } from '@/lib/utils';
import { home, login, register } from '@/routes';
import type { User } from '@/types';

const page = usePage();
// The kit types auth.user as always present; public pages also render for guests.
const user = computed(() => page.props.auth.user as User | null);
const { isCurrentUrl } = useCurrentUrl();

const nav = computed(() => [
    { title: trans('Home'), href: home(), exact: true },
    {
        title: trans('Browse cars'),
        href: AuctionController.index(),
        exact: false,
    },
    {
        title: trans('Results'),
        href: ResultsController.index(),
        exact: false,
    },
    {
        title: trans('Sell a car'),
        href: AuctionController.create(),
        exact: false,
    },
    ...(user.value
        ? [
              {
                  title: trans('My bids'),
                  href: AccountController.bids(),
                  exact: false,
              },
          ]
        : []),
]);

const sellHref = AuctionController.create();

// "Browse cars" covers /auctions and car pages, but not the sell form under /auctions/create.
const active = (item: {
    href: Parameters<typeof isCurrentUrl>[0];
    exact: boolean;
}) =>
    isCurrentUrl(item.href, undefined, !item.exact) &&
    (toUrl(item.href) === toUrl(sellHref) ||
        !isCurrentUrl(sellHref, undefined, true));
</script>

<template>
    <header class="border-b bg-card">
        <div
            class="mx-auto flex h-16 max-w-6xl items-center gap-3 px-4 sm:h-20 sm:gap-4"
        >
            <!-- On phones the wordmark yields first; the controls never shrink. -->
            <Link
                :href="home()"
                class="flex min-w-0 items-center gap-2 [&>div:last-child]:hidden min-[420px]:[&>div:last-child]:grid"
                :aria-label="$t('Home')"
            >
                <AppLogo />
            </Link>

            <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2">
                <LocaleSwitcher />
                <ThemeToggle />
                <template v-if="user">
                    <NotificationBell />
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="rounded-full"
                                :aria-label="$t('Account menu')"
                            >
                                <Avatar class="size-8">
                                    <AvatarFallback>{{
                                        getInitials(user.name)
                                    }}</AvatarFallback>
                                </Avatar>
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-56">
                            <UserMenuContent :user="user" />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </template>
                <template v-else>
                    <Button
                        variant="outline"
                        class="rounded-full border-brand px-4 text-brand hover:bg-brand/5 hover:text-brand sm:px-5"
                        as-child
                    >
                        <Link :href="login()">{{ $t('Log in') }}</Link>
                    </Button>
                    <!-- Register is also on the login page and in the footer; on phones it makes room. -->
                    <Button
                        class="hidden rounded-full bg-brand px-5 text-brand-foreground hover:bg-brand/90 sm:inline-flex"
                        as-child
                    >
                        <Link :href="register()">{{ $t('Register') }}</Link>
                    </Button>
                </template>
            </div>
        </div>

        <nav
            class="mx-auto flex max-w-6xl [scrollbar-width:none] gap-5 overflow-x-auto px-4 text-sm font-medium sm:gap-6"
            :aria-label="$t('Main')"
        >
            <Link
                v-for="item in nav"
                :key="item.title"
                :href="item.href"
                class="shrink-0 border-b-[3px] py-3 whitespace-nowrap transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                :class="
                    active(item)
                        ? 'border-brand text-foreground'
                        : 'border-transparent text-muted-foreground hover:text-foreground'
                "
                :aria-current="active(item) ? 'page' : undefined"
                >{{ item.title }}</Link
            >
        </nav>
    </header>
</template>
