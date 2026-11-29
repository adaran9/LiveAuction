<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import LocaleController from '@/actions/App/Http/Controllers/LocaleController';
import { Button } from '@/components/ui/button';

const page = usePage();
const current = computed(() => (page.props.locale as string) ?? 'en');
const next = computed(() => (current.value === 'ro' ? 'en' : 'ro'));

// The server remembers the choice (session).
function toggle() {
    const locale = next.value;
    router.post(
        LocaleController.update.url(),
        { locale },
        {
            preserveScroll: true,
            preserveState: true,
            // Reload so every text (also lists built in scripts and the server-rendered HTML) switches.
            onSuccess: () => window.location.reload(),
        },
    );
}
</script>

<template>
    <Button
        variant="ghost"
        size="sm"
        class="font-semibold tabular-nums"
        :aria-label="next === 'ro' ? 'Schimbă în română' : 'Switch to English'"
        @click="toggle"
    >
        {{ next.toUpperCase() }}
    </Button>
</template>
