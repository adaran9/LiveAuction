<script setup lang="ts">
import { Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/composables/useAppearance';

// Same setting as Settings → Appearance (stored per browser by the starter kit).
const { resolvedAppearance, updateAppearance } = useAppearance();
const isDark = computed(() => resolvedAppearance.value === 'dark');
</script>

<template>
    <Button
        variant="ghost"
        size="icon"
        :aria-label="
            isDark ? $t('Switch to light mode') : $t('Switch to dark mode')
        "
        :aria-pressed="isDark"
        @click="updateAppearance(isDark ? 'light' : 'dark')"
    >
        <Sun v-if="isDark" />
        <Moon v-else />
    </Button>
</template>
