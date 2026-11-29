<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';
import NativeSelect from '@/components/NativeSelect.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { AuctionFacets, AuctionFilters, CarOptions } from '@/types';

// `filters` is the page's reactive state; every change is applied right away.
// Options use :selected, not <select :value>, so values from the URL show on first render.
const props = defineProps<{
    filters: AuctionFilters;
    facets: AuctionFacets;
    options: CarOptions;
    idPrefix: string;
}>();

const emit = defineEmits<{ apply: [] }>();

type Key = keyof AuctionFilters;

function set(key: Key, event: Event) {
    const value = (event.target as HTMLInputElement | HTMLSelectElement).value;
    props.filters[key] = value || undefined;

    if (key === 'make') {
        props.filters.model = undefined;
    }

    emit('apply');
}

const id = (key: string) => `${props.idPrefix}-${key}`;

const enumSelects = [
    { key: 'fuel', label: trans('Fuel'), items: props.options.fuel },
    {
        key: 'transmission',
        label: trans('Gearbox'),
        items: props.options.transmission,
    },
    { key: 'body_type', label: trans('Body'), items: props.options.body_type },
] as const;

const numbers = [
    { key: 'year_from', label: trans('Year from'), placeholder: trans('Any') },
    { key: 'year_to', label: trans('Year to'), placeholder: trans('Any') },
    {
        key: 'mileage_max',
        label: trans('Max mileage (km)'),
        placeholder: trans('Any'),
    },
    {
        key: 'price_max',
        label: trans('Max price ($)'),
        placeholder: trans('Any'),
    },
] as const;
</script>

<template>
    <div class="flex flex-col gap-6">
        <div class="grid gap-2">
            <Label :for="id('make')">{{ $t('Make') }}</Label>
            <NativeSelect :id="id('make')" @change="set('make', $event)">
                <option value="" :selected="!filters.make">
                    {{ $t('Any make') }}
                </option>
                <option
                    v-for="make in facets.makes"
                    :key="make"
                    :value="make"
                    :selected="filters.make === make"
                >
                    {{ make }}
                </option>
            </NativeSelect>
        </div>

        <div class="grid gap-2">
            <Label :for="id('model')">{{ $t('Model') }}</Label>
            <NativeSelect
                :id="id('model')"
                :disabled="!filters.make"
                @change="set('model', $event)"
            >
                <option value="" :selected="!filters.model">
                    {{
                        filters.make
                            ? $t('Any model')
                            : $t('Choose a make first')
                    }}
                </option>
                <option
                    v-for="model in facets.models"
                    :key="model"
                    :value="model"
                    :selected="filters.model === model"
                >
                    {{ model }}
                </option>
            </NativeSelect>
        </div>

        <div v-for="select in enumSelects" :key="select.key" class="grid gap-2">
            <Label :for="id(select.key)">{{ select.label }}</Label>
            <NativeSelect
                :id="id(select.key)"
                @change="set(select.key, $event)"
            >
                <option value="" :selected="!filters[select.key]">
                    {{ $t('Any') }}
                </option>
                <option
                    v-for="item in select.items"
                    :key="item.value"
                    :value="item.value"
                    :selected="filters[select.key] === item.value"
                >
                    {{ item.label }}
                </option>
            </NativeSelect>
        </div>

        <div class="grid grid-cols-2 items-end gap-4">
            <div v-for="field in numbers" :key="field.key" class="grid gap-2">
                <Label :for="id(field.key)">{{ field.label }}</Label>
                <Input
                    :id="id(field.key)"
                    type="number"
                    min="0"
                    step="1"
                    inputmode="numeric"
                    :placeholder="field.placeholder"
                    :model-value="filters[field.key] ?? ''"
                    @change="set(field.key, $event)"
                />
            </div>
        </div>
    </div>
</template>
