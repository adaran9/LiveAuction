<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

// Native <select>: submits with forms and opens the platform picker on phones.
// Attributes and listeners (name, id, value, @change) fall through to the element.
const props = defineProps<{ class?: HTMLAttributes['class'] }>();
</script>

<template>
    <select
        :class="
            cn(
                'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm dark:bg-input/30',
                props.class,
            )
        "
    >
        <slot />
    </select>
</template>
