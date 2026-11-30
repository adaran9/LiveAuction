<script setup lang="ts">
import { computed } from 'vue';
import AppSelect from '@/components/AppSelect.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { AuctionFacets, AuctionFilters, CarOptions } from '@/types';

// `filters` is the page's reactive state; every change is applied right away.
const props = defineProps<{
    filters: AuctionFilters;
    facets: AuctionFacets;
    options: CarOptions;
    idPrefix: string;
}>();

const emit = defineEmits<{ apply: [] }>();

type Key = keyof AuctionFilters;

function set(key: Key, value: string) {
    props.filters[key] = value || undefined;

    if (key === 'make') {
        props.filters.model = undefined;
    }

    emit('apply');
}

const id = (key: string) => `${props.idPrefix}-${key}`;
const asOptions = (values: string[]) =>
    values.map((v) => ({ value: v, label: v }));

const makes = computed(() => asOptions(props.facets.makes));
const models = computed(() => asOptions(props.facets.models));

const enumSelects = [
    { key: 'fuel', label: 'Fuel', items: props.options.fuel },
    {
        key: 'transmission',
        label: 'Gearbox',
        items: props.options.transmission,
    },
    { key: 'body_type', label: 'Body', items: props.options.body_type },
] as const;

const numbers = [
    { key: 'year_from', label: 'Year from', placeholder: 'Any' },
    { key: 'year_to', label: 'Year to', placeholder: 'Any' },
    { key: 'mileage_max', label: 'Max mileage (km)', placeholder: 'Any' },
    { key: 'price_max', label: 'Max price ($)', placeholder: 'Any' },
] as const;
</script>

<template>
    <div class="flex flex-col gap-6">
        <div class="grid gap-2">
            <Label :for="id('make')">{{ $t('Make') }}</Label>
            <AppSelect
                :id="id('make')"
                :options="makes"
                :empty-label="$t('Any make')"
                :model-value="filters.make ?? ''"
                @update:model-value="set('make', $event)"
            />
        </div>

        <div class="grid gap-2">
            <Label :for="id('model')">{{ $t('Model') }}</Label>
            <AppSelect
                :id="id('model')"
                :options="models"
                :disabled="!filters.make"
                :empty-label="
                    filters.make ? $t('Any model') : $t('Choose a make first')
                "
                :model-value="filters.model ?? ''"
                @update:model-value="set('model', $event)"
            />
        </div>

        <div v-for="select in enumSelects" :key="select.key" class="grid gap-2">
            <Label :for="id(select.key)">{{ $t(select.label) }}</Label>
            <AppSelect
                :id="id(select.key)"
                :options="[...select.items]"
                :empty-label="$t('Any')"
                :model-value="(filters[select.key] as string | undefined) ?? ''"
                @update:model-value="set(select.key, $event)"
            />
        </div>

        <div class="grid grid-cols-2 items-end gap-4">
            <div v-for="field in numbers" :key="field.key" class="grid gap-2">
                <Label :for="id(field.key)">{{ $t(field.label) }}</Label>
                <Input
                    :id="id(field.key)"
                    type="number"
                    min="0"
                    step="1"
                    inputmode="numeric"
                    class="bg-card"
                    :placeholder="$t(field.placeholder)"
                    :model-value="filters[field.key] ?? ''"
                    @change="
                        set(
                            field.key,
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
            </div>
        </div>
    </div>
</template>
