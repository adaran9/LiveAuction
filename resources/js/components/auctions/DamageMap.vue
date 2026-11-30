<script setup lang="ts">
import { computed } from 'vue';
import { numbered, worstByZone } from '@/lib/damage';
import type { DamageKind } from '@/lib/damage';
import type { Damage } from '@/types';

// Line drawing of the car seen from above, front at the top, driver's left on the left.
// Panels are plain shapes clipped by the body outline, so their outer edges follow its curves.
const props = defineProps<{
    damages: Damage[];
    labels: Record<string, string>;
}>();

const BODY =
    'M112 26 Q150 18 188 26 Q228 34 232 84 L238 376 Q236 430 188 436 Q150 442 112 436 Q64 430 62 376 L68 84 Q72 34 112 26 Z';

type Panel = { zone: string; d: string; cx: number; cy: number };

const panels: Panel[] = [
    {
        zone: 'front_bumper',
        d: 'M40 0 H260 V56 Q150 44 40 56 Z',
        cx: 150,
        cy: 38,
    },
    {
        zone: 'hood',
        d: 'M96 58 Q150 50 204 58 L206 138 Q150 128 94 138 Z',
        cx: 150,
        cy: 96,
    },
    {
        zone: 'front_left_fender',
        d: 'M40 56 H96 L94 150 H40 Z',
        cx: 79,
        cy: 104,
    },
    {
        zone: 'front_right_fender',
        d: 'M204 56 H260 V150 H206 Z',
        cx: 221,
        cy: 104,
    },
    {
        zone: 'windshield',
        d: 'M94 140 Q150 130 206 140 L196 178 Q150 170 104 178 Z',
        cx: 150,
        cy: 158,
    },
    {
        zone: 'roof',
        d: 'M106 180 Q150 174 194 180 L194 296 Q150 302 106 296 Z',
        cx: 150,
        cy: 238,
    },
    {
        zone: 'front_left_door',
        d: 'M40 152 H94 Q100 190 104 226 H40 Z',
        cx: 79,
        cy: 192,
    },
    {
        zone: 'rear_left_door',
        d: 'M40 228 H104 Q102 270 96 306 H40 Z',
        cx: 79,
        cy: 266,
    },
    {
        zone: 'front_right_door',
        d: 'M206 152 H260 V226 H196 Q200 190 206 152 Z',
        cx: 221,
        cy: 192,
    },
    {
        zone: 'rear_right_door',
        d: 'M196 228 H260 V306 H204 Q198 270 196 228 Z',
        cx: 221,
        cy: 266,
    },
    {
        zone: 'rear_window',
        d: 'M106 298 Q150 304 194 298 L204 330 Q150 338 96 330 Z',
        cx: 150,
        cy: 316,
    },
    {
        zone: 'rear_left_fender',
        d: 'M40 308 H96 L94 404 H40 Z',
        cx: 79,
        cy: 356,
    },
    {
        zone: 'rear_right_fender',
        d: 'M204 308 H260 V404 H206 Z',
        cx: 221,
        cy: 356,
    },
    {
        zone: 'trunk',
        d: 'M96 332 Q150 340 204 332 L206 404 Q150 412 94 404 Z',
        cx: 150,
        cy: 372,
    },
    {
        zone: 'rear_bumper',
        d: 'M40 406 Q150 414 260 406 V460 H40 Z',
        cx: 150,
        cy: 424,
    },
];

const wheels = [
    { cx: 44, cy: 112 },
    { cx: 256, cy: 112 },
    { cx: 44, cy: 352 },
    { cx: 256, cy: 352 },
];

const list = computed(() => numbered(props.damages));
const worst = computed(() => worstByZone(list.value));
// Numbers per zone, e.g. "1, 3".
const numbersIn = (zone: string) =>
    list.value
        .filter((d) => d.zone === zone)
        .map((d) => d.n)
        .join(', ');

const fills: Record<DamageKind, string> = {
    scratch: 'fill-damage-scratch',
    other: 'fill-damage-other',
    severe: 'fill-damage-severe',
};
const fill = (zone: string) =>
    worst.value[zone] ? fills[worst.value[zone]] : 'fill-card';
</script>

<template>
    <svg
        viewBox="0 0 300 460"
        class="mx-auto h-auto w-full max-w-64 shrink-0 stroke-muted-foreground/60 sm:mx-0"
        role="img"
        :aria-label="$t('Damage map, car seen from above')"
        fill="none"
        stroke-width="1.4"
        stroke-linejoin="round"
    >
        <defs>
            <clipPath id="car-body">
                <path :d="BODY" />
            </clipPath>
        </defs>

        <!-- Wheels sit outside the body, as on a top view. -->
        <ellipse
            v-for="(w, i) in wheels"
            :key="`w${i}`"
            :cx="w.cx"
            :cy="w.cy"
            rx="18"
            ry="30"
            :class="fill('wheels')"
        >
            <title>{{ $t(labels.wheels ?? 'wheels') }}</title>
        </ellipse>

        <g clip-path="url(#car-body)">
            <path
                v-for="p in panels"
                :key="p.zone"
                :d="p.d"
                :class="fill(p.zone)"
            >
                <title>{{ $t(labels[p.zone] ?? p.zone) }}</title>
            </path>
        </g>
        <path :d="BODY" stroke-width="2" />

        <!-- Mirrors and roof rails: detail only, no zone. -->
        <path d="M64 150 Q50 150 48 162 L64 166 Z" class="fill-card" />
        <path d="M236 150 Q250 150 252 162 L236 166 Z" class="fill-card" />
        <rect x="114" y="196" width="6" height="86" rx="3" />
        <rect x="180" y="196" width="6" height="86" rx="3" />

        <g class="fill-foreground stroke-none text-[13px] font-semibold">
            <text
                v-for="p in panels.filter((p) => numbersIn(p.zone))"
                :key="`n-${p.zone}`"
                :x="p.cx"
                :y="p.cy + 4"
                text-anchor="middle"
            >
                {{ numbersIn(p.zone) }}
            </text>
            <text
                v-if="numbersIn('wheels')"
                :x="wheels[0].cx"
                :y="wheels[0].cy + 4"
                text-anchor="middle"
            >
                {{ numbersIn('wheels') }}
            </text>
        </g>
    </svg>
</template>
