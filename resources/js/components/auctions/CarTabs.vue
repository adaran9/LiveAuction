<script setup lang="ts">
import { getActiveLanguage, trans } from 'laravel-vue-i18n';
import { Check } from '@lucide/vue';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import { computed } from 'vue';
import DamageReport from '@/components/auctions/DamageReport.vue';
import VinPanel from '@/components/auctions/VinPanel.vue';
import { formatKm, horsepower, labelOf } from '@/lib/auction';
import type { Auction, CarOptions } from '@/types';

// OPENLANE-style details under the photos: profile, equipment, condition.
const props = defineProps<{
    auction: Auction & { equipment?: string[] };
    options: CarOptions & {
        equipment: { value: string; label: string; group: string }[];
    };
    vin: InstanceType<typeof VinPanel>['$props']['decoded'] | null;
}>();

const specs = computed(() => {
    const a = props.auction;

    return [
        [trans('Make'), a.make],
        [trans('Model'), a.model],
        [trans('Version'), a.variant ?? '—'],
        [
            trans('First registration'),
            new Intl.DateTimeFormat(
                getActiveLanguage() === 'ro' ? 'ro-RO' : 'en-US',
                {
                    month: 'short',
                    year: 'numeric',
                },
            ).format(new Date(a.first_registration)),
        ],
        [trans('Mileage'), formatKm(a.mileage_km)],
        [trans('Fuel'), labelOf(props.options.fuel, a.fuel)],
        [trans('Gearbox'), labelOf(props.options.transmission, a.transmission)],
        [trans('Power'), `${a.power_kw} kW (${horsepower(a.power_kw)} hp)`],
        [trans('Engine'), a.engine_cc ? `${a.engine_cc} cc` : '—'],
        [trans('Body'), labelOf(props.options.body_type, a.body_type)],
        [trans('Color'), a.color],
        [trans('Doors / seats'), `${a.doors} / ${a.seats}`],
        [trans('Damaged'), a.damaged ? trans('Yes') : trans('No')],
        [trans('Location'), a.location],
        ...(a.vin !== undefined ? [['VIN', a.vin ?? '—']] : []),
    ];
});

// Only the groups the car has something in, in the catalogue's order.
const equipment = computed(() => {
    const have = new Set(props.auction.equipment ?? []);
    const groups = new Map<string, string[]>();

    for (const item of props.options.equipment) {
        if (have.has(item.value)) {
            groups.set(item.group, [
                ...(groups.get(item.group) ?? []),
                item.label,
            ]);
        }
    }

    return [...groups.entries()];
});

const damageCount = computed(() => props.auction.damages?.length ?? 0);
const tabs = computed(() => [
    { value: 'profile', label: trans('Car profile') },
    {
        value: 'equipment',
        label: trans('Equipment'),
        count: props.auction.equipment?.length ?? 0,
    },
    { value: 'condition', label: trans('Condition'), count: damageCount.value },
]);
</script>

<template>
    <TabsRoot default-value="profile" class="flex flex-col gap-4">
        <TabsList
            class="grid grid-cols-3 gap-1 rounded-full border bg-card p-1"
            :aria-label="$t('Car details')"
        >
            <TabsTrigger
                v-for="tab in tabs"
                :key="tab.value"
                :value="tab.value"
                class="rounded-full px-3 py-2 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none data-[state=active]:bg-brand data-[state=active]:text-brand-foreground"
            >
                {{ tab.label
                }}<span v-if="tab.count" class="ml-1 tabular-nums opacity-80"
                    >({{ tab.count }})</span
                >
            </TabsTrigger>
        </TabsList>

        <TabsContent
            value="profile"
            class="flex flex-col gap-4 focus-visible:outline-none"
        >
            <dl
                class="grid gap-x-8 rounded-md border bg-card px-6 py-2 text-sm sm:grid-cols-2"
            >
                <div
                    v-for="[term, value] in specs"
                    :key="term"
                    class="flex items-baseline justify-between gap-4 border-b py-2.5 last:border-b-0 sm:[&:nth-last-child(2):nth-child(odd)]:border-b-0"
                >
                    <dt class="text-muted-foreground">{{ term }}</dt>
                    <dd class="text-right font-medium">{{ value }}</dd>
                </div>
            </dl>
            <section class="flex flex-col gap-2 rounded-md border bg-card p-6">
                <h2 class="text-lg font-semibold">{{ $t('Description') }}</h2>
                <p class="text-sm whitespace-pre-line">
                    {{ auction.description }}
                </p>
            </section>
        </TabsContent>

        <TabsContent value="equipment" class="focus-visible:outline-none">
            <div class="rounded-md border bg-card p-6">
                <p
                    v-if="!equipment.length"
                    class="text-sm text-muted-foreground"
                >
                    {{ $t('The seller listed no equipment.') }}
                </p>
                <div v-else class="grid gap-6 sm:grid-cols-2">
                    <section
                        v-for="[group, items] in equipment"
                        :key="group"
                        class="flex flex-col gap-2"
                    >
                        <h3 class="font-semibold">{{ $t(group) }}</h3>
                        <ul class="flex flex-col gap-1.5 text-sm">
                            <li
                                v-for="item in items"
                                :key="item"
                                class="flex items-center gap-2"
                            >
                                <Check
                                    class="size-4 shrink-0 text-brand"
                                    aria-hidden="true"
                                />
                                {{ $t(item) }}
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
        </TabsContent>

        <TabsContent
            value="condition"
            class="flex flex-col gap-4 focus-visible:outline-none"
        >
            <DamageReport :damages="auction.damages ?? []" :options="options" />
            <VinPanel
                v-if="vin && auction.vin"
                :auction-id="auction.id"
                :vin="auction.vin"
                :decoded="vin"
            />
        </TabsContent>
    </TabsRoot>
</template>
