<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import AppLogo from '@/components/AppLogo.vue';
import NotificationBell from '@/components/NotificationBell.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { getInitials } from '@/composables/useInitials';
import { home, login, register } from '@/routes';
import type { User } from '@/types';

const page = usePage();
// The kit types auth.user as always present; public pages also render for guests.
const user = computed(() => page.props.auth.user as User | null);
</script>

<template>
    <header class="border-b">
        <div
            class="mx-auto flex h-16 max-w-7xl items-center gap-2 px-4 sm:gap-6 sm:px-6"
        >
            <Link :href="home()" class="flex items-center gap-2">
                <AppLogo />
            </Link>

            <nav class="flex items-center gap-1 text-sm">
                <!-- On phones the logo (home) and its search lead to the catalogue. -->
                <Button variant="ghost" class="hidden sm:inline-flex" as-child>
                    <Link :href="AuctionController.index()">Browse cars</Link>
                </Button>
                <Button variant="ghost" as-child>
                    <Link :href="AuctionController.create()">Sell a car</Link>
                </Button>
            </nav>

            <div class="ml-auto flex items-center gap-1 sm:gap-2">
                <NotificationBell v-if="user" />
                <DropdownMenu v-if="user">
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="rounded-full"
                            aria-label="Account menu"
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
                <template v-else>
                    <Button variant="ghost" as-child>
                        <Link :href="login()">Log in</Link>
                    </Button>
                    <Button as-child>
                        <Link :href="register()">Register</Link>
                    </Button>
                </template>
            </div>
        </div>
    </header>
</template>
