<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import LocaleController from '@/actions/App/Http/Controllers/LocaleController';

const page = usePage();
const current = computed(() => (page.props.locale as string) ?? 'en');

const locales = [
    { code: 'en', label: 'EN', name: 'English' },
    { code: 'ro', label: 'RO', name: 'Română' },
];

// The server remembers the choice (session); reload so every text, also server-rendered, switches.
function choose(code: string) {
    if (code === current.value) {
        return;
    }

    router.post(
        LocaleController.update.url(),
        { locale: code },
        { preserveScroll: true, onSuccess: () => window.location.reload() },
    );
}
</script>

<template>
    <div
        role="group"
        aria-label="Language / Limbă"
        class="inline-flex overflow-hidden rounded-full border border-brand text-xs font-semibold"
    >
        <button
            v-for="locale in locales"
            :key="locale.code"
            type="button"
            :lang="locale.code"
            :aria-pressed="locale.code === current"
            :title="locale.name"
            class="px-3 py-1.5 transition-colors focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
            :class="
                locale.code === current
                    ? 'bg-brand text-brand-foreground'
                    : 'bg-card text-brand hover:bg-brand/10'
            "
            @click="choose(locale.code)"
        >
            {{ locale.label }}
        </button>
    </div>
</template>
