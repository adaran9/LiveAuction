import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { initializeFlashToast } from '@/lib/flashToast';
import { configureEcho } from '@laravel/echo-vue';
import { i18nVue } from 'laravel-vue-i18n';

// All translations bundled up front so server rendering and hydration use the same language.
const translations = import.meta.glob<{ default: Record<string, string> }>(
    '../../lang/*.json',
    { eager: true },
);

configureEcho({
    broadcaster: 'reverb',
});

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name.startsWith('auth/'):
                return AuthLayout;
            case name === 'Home' ||
                name.startsWith('auctions/') ||
                name.startsWith('account/') ||
                name.startsWith('payments/') ||
                name.startsWith('results/'):
                return SiteLayout;
            case name.startsWith('settings/'):
                return [SiteLayout, SettingsLayout];
            case name.startsWith('admin/'):
                return [SiteLayout, AdminLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app, { page }) => {
        app.use(i18nVue, {
            lang: (page.props.locale as string | undefined) ?? 'en',
            fallbackLang: 'en',
            resolve: (lang: string) =>
                translations[`../../lang/${lang}.json`]?.default ?? {},
        });

        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
