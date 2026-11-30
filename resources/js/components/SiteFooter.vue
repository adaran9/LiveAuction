<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AccountController from '@/actions/App/Http/Controllers/AccountController';
import ResultsController from '@/actions/App/Http/Controllers/ResultsController';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import Wordmark from '@/components/Wordmark.vue';
import { home, login, register } from '@/routes';
import { edit } from '@/routes/profile';

const page = usePage();
const signedIn = computed(() => Boolean(page.props.auth.user));

// Only links to pages that exist.
const columns = computed(() => [
    {
        title: trans('Buy'),
        links: [
            { label: trans('Browse cars'), href: AuctionController.index() },
            {
                label: trans('Auction results'),
                href: ResultsController.index(),
            },
            {
                label: trans('Ending soon'),
                href: AuctionController.index({ query: { sort: 'ending' } }),
            },
            {
                label: trans('Just listed'),
                href: AuctionController.index({ query: { sort: 'newest' } }),
            },
        ],
    },
    {
        title: trans('Sell'),
        links: [
            { label: trans('Sell a car'), href: AuctionController.create() },
            { label: trans('My listings'), href: AccountController.auctions() },
        ],
    },
    {
        title: trans('Account'),
        links: signedIn.value
            ? [
                  { label: trans('My bids'), href: AccountController.bids() },
                  {
                      label: trans('Watchlist'),
                      href: AccountController.watchlist(),
                  },
                  { label: trans('Settings'), href: edit() },
              ]
            : [
                  { label: trans('Log in'), href: login() },
                  { label: trans('Register'), href: register() },
              ],
    },
]);
</script>

<template>
    <footer class="mt-16 bg-navy text-navy-foreground">
        <div
            class="mx-auto grid max-w-6xl gap-10 px-4 py-12 md:grid-cols-[1.4fr_repeat(3,1fr)]"
        >
            <div class="flex flex-col gap-3">
                <Link
                    :href="home()"
                    class="flex items-center gap-2"
                    :aria-label="$t('Home')"
                >
                    <span
                        class="flex size-8 items-center justify-center rounded-md bg-brand text-white"
                    >
                        <AppLogoIcon class="size-6 fill-current" />
                    </span>
                    <Wordmark on-dark class="text-lg" />
                </Link>
                <p class="max-w-xs text-sm opacity-80">
                    {{
                        $t(
                            'Live car auctions with real-time bidding, anti-sniping and transparent results.',
                        )
                    }}
                </p>
            </div>

            <nav
                v-for="column in columns"
                :key="column.title"
                :aria-label="column.title"
                class="flex flex-col gap-3"
            >
                <h2 class="text-sm font-semibold">{{ column.title }}</h2>
                <ul class="flex flex-col gap-2 text-sm">
                    <li v-for="link in column.links" :key="link.label">
                        <Link
                            :href="link.href"
                            class="inline-flex h-6 items-center underline-offset-4 opacity-80 hover:underline hover:opacity-100"
                            >{{ link.label }}</Link
                        >
                    </li>
                </ul>
            </nav>
        </div>

        <div class="border-t border-white/15">
            <div
                class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-5 text-xs opacity-80 sm:flex-row sm:justify-between"
            >
                <p>
                    © {{ new Date().getFullYear() }}
                    {{ $t('LiveAuction. Demo project.') }}
                </p>
                <p>
                    {{ $t('Car photos from') }}
                    <a
                        href="https://commons.wikimedia.org"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="underline underline-offset-2"
                        >{{ $t('Wikimedia Commons') }}</a
                    >{{ $t('; author and license under each photo.') }}
                </p>
            </div>
        </div>
    </footer>
</template>
