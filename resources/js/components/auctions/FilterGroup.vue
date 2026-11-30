<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { ref } from 'vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';

// One collapsible block of the "Refine by" panel; the badge counts what is selected inside.
const props = defineProps<{ title: string; open?: boolean; active?: number }>();
const isOpen = ref(props.open ?? false);
</script>

<template>
    <Collapsible
        v-model:open="isOpen"
        class="border-t pt-3 first:border-t-0 first:pt-0"
    >
        <CollapsibleTrigger
            class="flex w-full items-center justify-between gap-2 py-1 text-left text-sm font-semibold focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
        >
            <span class="flex items-center gap-2">
                {{ title }}
                <span
                    v-if="active"
                    class="rounded-full bg-brand px-1.5 text-xs font-medium text-brand-foreground tabular-nums"
                    >{{ active }}</span
                >
            </span>
            <ChevronDown
                class="size-4 shrink-0 transition-transform motion-reduce:transition-none"
                :class="isOpen ? 'rotate-180' : ''"
                aria-hidden="true"
            />
        </CollapsibleTrigger>
        <CollapsibleContent class="pt-3 pb-1">
            <slot />
        </CollapsibleContent>
    </Collapsible>
</template>
