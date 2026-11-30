<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { computed, ref, watch } from 'vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';

// Styled dropdown (kit Select) in place of the OS list. Works controlled (v-model) or inside a
// plain form (name + defaultValue). An empty value is shown as `emptyLabel` (e.g. "Any").
const ALL = '__all';

const props = defineProps<{
    options: { value: string; label: string }[];
    modelValue?: string;
    defaultValue?: string;
    placeholder?: string;
    emptyLabel?: string;
    name?: string;
    id?: string;
    disabled?: boolean;
    required?: boolean;
    ariaLabel?: string;
    class?: HTMLAttributes['class'];
}>();

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

const local = ref(props.modelValue ?? props.defaultValue ?? '');
watch(
    () => props.modelValue,
    (value) => {
        if (value !== undefined) {
            local.value = value;
        }
    },
);

const inner = computed({
    get: () =>
        local.value === '' ? (props.emptyLabel ? ALL : undefined) : local.value,
    set: (value: unknown) => {
        const next = !value || value === ALL ? '' : String(value);
        local.value = next;
        emit('update:modelValue', next);
    },
});
</script>

<template>
    <Select
        v-model="inner"
        :name="name"
        :disabled="disabled"
        :required="required"
    >
        <SelectTrigger
            :id="id"
            :aria-label="ariaLabel"
            :class="cn('w-full bg-card', props.class)"
        >
            <SelectValue :placeholder="placeholder" />
        </SelectTrigger>
        <SelectContent>
            <SelectItem v-if="emptyLabel" :value="ALL">{{
                emptyLabel
            }}</SelectItem>
            <SelectItem
                v-for="option in options"
                :key="option.value"
                :value="option.value"
                >{{ option.label }}</SelectItem
            >
        </SelectContent>
    </Select>
</template>
