<script setup lang="ts">
import { computed } from 'vue';
import DamageMap from '@/components/auctions/DamageMap.vue';
import { numbered } from '@/lib/damage';
import type { CarOptions, Damage } from '@/types';

const props = defineProps<{ damages: Damage[]; options: CarOptions }>();

const label = (list: { value: string; label: string }[]) =>
    Object.fromEntries(list.map((o) => [o.value, o.label]));
const zones = computed(() => label(props.options.damage_zone));
const types = computed(() => label(props.options.damage_type));

// Same numbers as the markers on the map.
const list = computed(() => numbered(props.damages));
const groups = computed(() =>
    [
        {
            title: 'Normal damage',
            items: list.value.filter((d) => d.kind !== 'severe'),
        },
        {
            title: 'Severe damage',
            items: list.value.filter((d) => d.kind === 'severe'),
        },
    ].filter((g) => g.items.length),
);
</script>

<template>
    <section
        class="flex flex-col gap-4 rounded-md border bg-card p-6"
        aria-labelledby="condition"
    >
        <h2 id="condition" class="text-lg font-semibold">
            {{ $t('Damage locations') }}
        </h2>
        <div class="flex flex-col gap-6 sm:flex-row">
            <DamageMap :damages="damages" :labels="zones" />
            <div class="flex flex-1 flex-col gap-5 text-sm">
                <p v-if="!list.length" class="text-muted-foreground">
                    {{ $t('The seller reported no damage.') }}
                </p>
                <div
                    v-for="g in groups"
                    :key="g.title"
                    class="flex flex-col gap-2"
                >
                    <h3 class="font-semibold">{{ $t(g.title) }}</h3>
                    <ol class="flex flex-col gap-1.5">
                        <li v-for="d in g.items" :key="d.n" class="flex gap-2">
                            <span
                                class="w-5 shrink-0 font-semibold tabular-nums"
                                >{{ d.n }}.</span
                            >
                            <span
                                >{{ $t(zones[d.zone] ?? d.zone) }}:
                                <span class="text-muted-foreground">{{
                                    $t(types[d.type] ?? d.type)
                                }}</span
                                ><template v-if="d.note">
                                    <span class="text-muted-foreground">
                                        · {{ d.note }}</span
                                    ></template
                                ></span
                            >
                        </li>
                    </ol>
                </div>
                <ul
                    class="mt-auto flex flex-wrap items-center gap-4 text-xs text-muted-foreground"
                    :aria-label="$t('Legend')"
                >
                    <li class="flex items-center gap-1.5">
                        <span
                            class="size-3 rounded-sm border bg-damage-scratch"
                        ></span
                        >{{ $t('Scratch') }}
                    </li>
                    <li class="flex items-center gap-1.5">
                        <span
                            class="size-3 rounded-sm border bg-damage-other"
                        ></span
                        >{{ $t('Other damage') }}
                    </li>
                    <li class="flex items-center gap-1.5">
                        <span
                            class="size-3 rounded-sm border bg-damage-severe"
                        ></span
                        >{{ $t('Severe') }}
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>
