<script setup lang="ts">
import { computed } from 'vue';
import type { Damage } from '@/types';

// Car seen from above, front at the top; the driver's left is on the left.
const props = defineProps<{
    damages: Damage[];
    labels: Record<string, string>;
}>();

type Shape = {
    zone: string;
    x: number;
    y: number;
    w: number;
    h: number;
    r?: number;
};

const shapes: Shape[] = [
    { zone: 'front_bumper', x: 50, y: 10, w: 100, h: 20, r: 8 },
    { zone: 'hood', x: 56, y: 32, w: 88, h: 70 },
    { zone: 'windshield', x: 60, y: 104, w: 80, h: 30 },
    { zone: 'roof', x: 60, y: 136, w: 80, h: 110 },
    { zone: 'rear_window', x: 60, y: 248, w: 80, h: 28 },
    { zone: 'trunk', x: 56, y: 278, w: 88, h: 70 },
    { zone: 'rear_bumper', x: 50, y: 350, w: 100, h: 20, r: 8 },
    { zone: 'front_left_fender', x: 22, y: 32, w: 32, h: 70 },
    { zone: 'front_left_door', x: 22, y: 104, w: 32, h: 70 },
    { zone: 'rear_left_door', x: 22, y: 176, w: 32, h: 70 },
    { zone: 'rear_left_fender', x: 22, y: 248, w: 32, h: 100 },
    { zone: 'front_right_fender', x: 146, y: 32, w: 32, h: 70 },
    { zone: 'front_right_door', x: 146, y: 104, w: 32, h: 70 },
    { zone: 'rear_right_door', x: 146, y: 176, w: 32, h: 70 },
    { zone: 'rear_right_fender', x: 146, y: 248, w: 32, h: 100 },
    { zone: 'wheels', x: 6, y: 52, w: 12, h: 36, r: 4 },
    { zone: 'wheels', x: 182, y: 52, w: 12, h: 36, r: 4 },
    { zone: 'wheels', x: 6, y: 288, w: 12, h: 36, r: 4 },
    { zone: 'wheels', x: 182, y: 288, w: 12, h: 36, r: 4 },
];

// The worst severity per zone decides its colour.
const worst = computed(() => {
    const map: Record<string, 'minor' | 'major'> = {};
    for (const d of props.damages) {
        if (d.zone && (map[d.zone] !== 'major' || d.severity === 'major')) {
            map[d.zone] = d.severity;
        }
    }
    return map;
});

const fill = (zone: string) =>
    worst.value[zone] === 'major'
        ? 'fill-danger'
        : worst.value[zone] === 'minor'
          ? 'fill-danger/35'
          : 'fill-muted';
</script>

<template>
    <svg
        viewBox="0 0 200 380"
        class="h-auto w-full max-w-48"
        role="img"
        :aria-label="$t('Damage map, car seen from above')"
    >
        <rect
            v-for="(s, i) in shapes"
            :key="i"
            :x="s.x"
            :y="s.y"
            :width="s.w"
            :height="s.h"
            :rx="s.r ?? 3"
            class="stroke-border"
            :class="fill(s.zone)"
            stroke-width="1.5"
        >
            <title>
                {{ $t(labels[s.zone] ?? s.zone) }}
            </title>
        </rect>
    </svg>
</template>
