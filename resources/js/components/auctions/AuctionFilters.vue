<script setup lang="ts">
import { Search } from '@lucide/vue';
import { computed } from 'vue';
import AppSelect from '@/components/AppSelect.vue';
import CheckList from '@/components/auctions/CheckList.vue';
import FilterGroup from '@/components/auctions/FilterGroup.vue';
import { Input } from '@/components/ui/input';
import type { AuctionFacets, AuctionFilters, CarOptions } from '@/types';

// `filters` is the page's reactive state; every change is applied right away.
const props = defineProps<{
    filters: AuctionFilters;
    facets: AuctionFacets;
    options: CarOptions;
    countries: Record<string, string>;
    idPrefix: string;
}>();

const emit = defineEmits<{ apply: [] }>();

type ListKey =
    | 'fuel'
    | 'transmission'
    | 'body_type'
    | 'country'
    | 'equipment'
    | 'focus';
type ValueKey = Exclude<keyof AuctionFilters, ListKey>;

const listOf = (key: ListKey): string[] => {
    const value = props.filters[key];
    return Array.isArray(value) ? value : value ? [value] : [];
};

function toggle(key: ListKey, value: string) {
    const list = listOf(key);
    props.filters[key] = list.includes(value)
        ? list.filter((v) => v !== value)
        : [...list, value];
    emit('apply');
}

function set(key: ValueKey, value: string) {
    props.filters[key] = value || undefined;

    if (key === 'make') {
        props.filters.model = undefined;
    }

    emit('apply');
}

const id = (key: string) => `${props.idPrefix}-${key}`;
const asOptions = (values: string[]) =>
    values.map((v) => ({ value: v, label: v }));
const filled = (...keys: (keyof AuctionFilters)[]) =>
    keys.filter((k) => {
        const v = props.filters[k];
        return Array.isArray(v) ? v.length > 0 : Boolean(v);
    }).length;

const focusOptions = [
    { value: 'buy_now', label: 'Buy now available' },
    { value: 'ending_today', label: 'Ending within 24 hours' },
    { value: 'no_bids', label: 'No bids yet' },
    { value: 'no_reserve', label: 'No reserve' },
];
const countryOptions = computed(() =>
    Object.entries(props.countries)
        .filter(
            ([code]) =>
                (props.facets.counts.country[code] ?? 0) > 0 ||
                listOf('country').includes(code),
        )
        .map(([value, label]) => ({ value, label })),
);
const seats = ['2', '4', '5', '7', '8'].map((n) => ({
    value: n,
    label: `${n}+`,
}));
</script>

<template>
    <div class="flex flex-col gap-3">
        <form class="relative" role="search" @submit.prevent="emit('apply')">
            <label :for="id('q')" class="sr-only">{{ $t('Search') }}</label>
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <Input
                :id="id('q')"
                type="search"
                class="bg-card pl-9"
                :placeholder="$t('Make, model, version…')"
                :model-value="filters.q ?? ''"
                @change="set('q', ($event.target as HTMLInputElement).value)"
            />
        </form>

        <FilterGroup :title="$t('Focus on')" open :active="filled('focus')">
            <CheckList
                :name="id('focus')"
                :options="focusOptions"
                :selected="listOf('focus')"
                :counts="facets.counts.focus"
                @toggle="toggle('focus', $event)"
            />
        </FilterGroup>

        <FilterGroup
            :title="$t('Make & model')"
            open
            :active="filled('make', 'model')"
        >
            <div class="flex flex-col gap-2">
                <AppSelect
                    :id="id('make')"
                    :aria-label="$t('Make')"
                    :options="asOptions(facets.makes)"
                    :empty-label="$t('Any make')"
                    :model-value="filters.make ?? ''"
                    @update:model-value="set('make', $event)"
                />
                <AppSelect
                    :id="id('model')"
                    :aria-label="$t('Model')"
                    :options="asOptions(facets.models)"
                    :disabled="!filters.make"
                    :empty-label="
                        filters.make
                            ? $t('Any model')
                            : $t('Choose a make first')
                    "
                    :model-value="filters.model ?? ''"
                    @update:model-value="set('model', $event)"
                />
            </div>
        </FilterGroup>

        <FilterGroup :title="$t('Fuel')" open :active="filled('fuel')">
            <CheckList
                :name="id('fuel')"
                :options="options.fuel"
                :selected="listOf('fuel')"
                :counts="facets.counts.fuel"
                @toggle="toggle('fuel', $event)"
            />
        </FilterGroup>

        <FilterGroup
            :title="$t('Price ($)')"
            open
            :active="filled('price_min', 'price_max')"
        >
            <div class="grid grid-cols-2 gap-2">
                <Input
                    :id="id('price_min')"
                    type="number"
                    min="0"
                    inputmode="numeric"
                    class="bg-card"
                    :aria-label="$t('Price from ($)')"
                    :placeholder="$t('From')"
                    :model-value="filters.price_min ?? ''"
                    @change="
                        set(
                            'price_min',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
                <Input
                    :id="id('price_max')"
                    type="number"
                    min="0"
                    inputmode="numeric"
                    class="bg-card"
                    :aria-label="$t('Price up to ($)')"
                    :placeholder="$t('To')"
                    :model-value="filters.price_max ?? ''"
                    @change="
                        set(
                            'price_max',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
            </div>
        </FilterGroup>

        <FilterGroup
            :title="$t('First registration')"
            :active="filled('year_from', 'year_to')"
        >
            <div class="grid grid-cols-2 gap-2">
                <Input
                    :id="id('year_from')"
                    type="number"
                    min="1950"
                    inputmode="numeric"
                    class="bg-card"
                    :aria-label="$t('Year from')"
                    :placeholder="$t('From')"
                    :model-value="filters.year_from ?? ''"
                    @change="
                        set(
                            'year_from',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
                <Input
                    :id="id('year_to')"
                    type="number"
                    min="1950"
                    inputmode="numeric"
                    class="bg-card"
                    :aria-label="$t('Year to')"
                    :placeholder="$t('To')"
                    :model-value="filters.year_to ?? ''"
                    @change="
                        set(
                            'year_to',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
            </div>
        </FilterGroup>

        <FilterGroup :title="$t('Gearbox')" :active="filled('transmission')">
            <CheckList
                :name="id('transmission')"
                :options="options.transmission"
                :selected="listOf('transmission')"
                :counts="facets.counts.transmission"
                @toggle="toggle('transmission', $event)"
            />
        </FilterGroup>

        <FilterGroup :title="$t('Mileage')" :active="filled('mileage_max')">
            <Input
                :id="id('mileage_max')"
                type="number"
                min="0"
                inputmode="numeric"
                class="bg-card"
                :aria-label="$t('Max mileage (km)')"
                :placeholder="$t('Up to (km)')"
                :model-value="filters.mileage_max ?? ''"
                @change="
                    set(
                        'mileage_max',
                        ($event.target as HTMLInputElement).value,
                    )
                "
            />
        </FilterGroup>

        <FilterGroup :title="$t('Body')" :active="filled('body_type')">
            <CheckList
                :name="id('body_type')"
                :options="options.body_type"
                :selected="listOf('body_type')"
                :counts="facets.counts.body_type"
                @toggle="toggle('body_type', $event)"
            />
        </FilterGroup>

        <FilterGroup :title="$t('Country')" :active="filled('country')">
            <CheckList
                :name="id('country')"
                :options="countryOptions"
                :selected="listOf('country')"
                :counts="facets.counts.country"
                @toggle="toggle('country', $event)"
            />
        </FilterGroup>

        <FilterGroup :title="$t('Damage')" :active="filled('damage')">
            <AppSelect
                :id="id('damage')"
                :aria-label="$t('Damage')"
                :options="[
                    { value: 'none', label: $t('No damage') },
                    { value: 'any', label: $t('With damage') },
                ]"
                :empty-label="$t('Any')"
                :model-value="filters.damage ?? ''"
                @update:model-value="set('damage', $event)"
            />
        </FilterGroup>

        <FilterGroup
            :title="$t('Power (hp)')"
            :active="filled('power_min', 'power_max')"
        >
            <div class="grid grid-cols-2 gap-2">
                <Input
                    :id="id('power_min')"
                    type="number"
                    min="0"
                    inputmode="numeric"
                    class="bg-card"
                    :aria-label="$t('Power from (hp)')"
                    :placeholder="$t('From')"
                    :model-value="filters.power_min ?? ''"
                    @change="
                        set(
                            'power_min',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
                <Input
                    :id="id('power_max')"
                    type="number"
                    min="0"
                    inputmode="numeric"
                    class="bg-card"
                    :aria-label="$t('Power up to (hp)')"
                    :placeholder="$t('To')"
                    :model-value="filters.power_max ?? ''"
                    @change="
                        set(
                            'power_max',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
            </div>
        </FilterGroup>

        <FilterGroup :title="$t('Seats')" :active="filled('seats_min')">
            <AppSelect
                :id="id('seats_min')"
                :aria-label="$t('Seats')"
                :options="seats"
                :empty-label="$t('Any')"
                :model-value="
                    filters.seats_min ? String(filters.seats_min) : ''
                "
                @update:model-value="set('seats_min', $event)"
            />
        </FilterGroup>

        <FilterGroup :title="$t('Equipment')" :active="filled('equipment')">
            <CheckList
                :name="id('equipment')"
                :options="options.equipment"
                :selected="listOf('equipment')"
                :limit="8"
                @toggle="toggle('equipment', $event)"
            />
        </FilterGroup>
    </div>
</template>
