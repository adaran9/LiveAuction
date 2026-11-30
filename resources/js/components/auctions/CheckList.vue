<script setup lang="ts">
import { computed, ref } from 'vue';
import { Checkbox } from '@/components/ui/checkbox';

// Ticked options with their result counts (OPENLANE-style); long lists fold after `limit`.
const props = defineProps<{
    name: string;
    options: { value: string; label: string }[];
    selected: string[];
    counts?: Record<string, number>;
    limit?: number;
}>();

const emit = defineEmits<{ toggle: [value: string] }>();

const expanded = ref(false);
const limit = computed(() => props.limit ?? 6);
const visible = computed(() =>
    expanded.value ? props.options : props.options.slice(0, limit.value),
);
</script>

<template>
    <div class="flex flex-col gap-2">
        <label
            v-for="option in visible"
            :key="option.value"
            class="flex cursor-pointer items-center gap-2.5 text-sm"
            :class="
                counts &&
                !counts[option.value] &&
                !selected.includes(option.value)
                    ? 'text-muted-foreground'
                    : ''
            "
        >
            <Checkbox
                :id="`${name}-${option.value}`"
                :model-value="selected.includes(option.value)"
                @update:model-value="emit('toggle', option.value)"
            />
            <span class="flex-1">{{ $t(option.label) }}</span>
            <span
                v-if="counts"
                class="text-xs text-muted-foreground tabular-nums"
                >{{ counts[option.value] ?? 0 }}</span
            >
        </label>
        <button
            v-if="options.length > limit"
            type="button"
            class="self-start text-sm font-medium text-brand hover:underline"
            @click="expanded = !expanded"
        >
            {{ expanded ? $t('Show less') : $t('Show more') }}
        </button>
    </div>
</template>
