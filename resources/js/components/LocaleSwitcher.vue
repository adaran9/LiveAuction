<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { loadLanguageAsync } from 'laravel-vue-i18n';
import { ref, watch } from 'vue';
import LocaleController from '@/actions/App/Http/Controllers/LocaleController';

const page = usePage();
const current = ref((page.props.locale as string) ?? 'en');
watch(
    () => page.props.locale,
    (locale) => (current.value = (locale as string) ?? 'en'),
);

const locales = [
    { code: 'en', label: 'EN', name: 'English' },
    { code: 'ro', label: 'RO', name: 'Română' },
];

// No page reload: the server stores the choice and sends the page props back in the new
// language, then the client texts switch in place. The pill slides right away.
function choose(code: string) {
    if (code === current.value) {
        return;
    }

    const previous = current.value;
    current.value = code;

    router.post(
        LocaleController.update.url(),
        { locale: code },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                void loadLanguageAsync(code);
                document.documentElement.lang = code;
            },
            onError: () => (current.value = previous),
        },
    );
}
</script>

<template>
    <div
        role="group"
        aria-label="Language / Limbă"
        class="relative inline-grid grid-cols-2 rounded-full border border-brand bg-card p-0.5 text-xs font-semibold"
    >
        <span
            aria-hidden="true"
            class="absolute inset-y-0.5 left-0.5 w-[calc(50%-2px)] rounded-full bg-brand transition-transform duration-300 ease-out motion-reduce:transition-none"
            :class="current === 'ro' ? 'translate-x-full' : 'translate-x-0'"
        />
        <button
            v-for="locale in locales"
            :key="locale.code"
            type="button"
            :lang="locale.code"
            :aria-pressed="locale.code === current"
            :title="locale.name"
            class="relative z-10 rounded-full px-3 py-1 transition-colors duration-300 focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none motion-reduce:transition-none"
            :class="
                locale.code === current
                    ? 'text-brand-foreground'
                    : 'text-brand hover:text-brand/80'
            "
            @click="choose(locale.code)"
        >
            {{ locale.label }}
        </button>
    </div>
</template>
