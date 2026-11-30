<script setup lang="ts">
import { computed } from 'vue';
import DamageMap from '@/components/auctions/DamageMap.vue';
import type { CarOptions, Damage } from '@/types';

const props = defineProps<{ damages: Damage[]; options: CarOptions }>();

const label = (list: { value: string; label: string }[]) =>
    Object.fromEntries(list.map((o) => [o.value, o.label]));
const zones = computed(() => label(props.options.damage_zone));
const types = computed(() => label(props.options.damage_type));
</script>

<template>
    <section
        class="flex flex-col gap-4 rounded-md border bg-card p-6"
        aria-labelledby="condition"
    >
        <h2 id="condition" class="text-lg font-semibold">
            {{ $t('Condition report') }}
        </h2>
        <div class="flex flex-col gap-6 sm:flex-row">
            <DamageMap :damages="damages" :labels="zones" />
            <div class="flex flex-1 flex-col gap-3 text-sm">
                <p v-if="!damages.length" class="text-muted-foreground">
                    {{ $t('The seller reported no damage.') }}
                </p>
                <ul v-else class="flex flex-col divide-y">
                    <li
                        v-for="(d, i) in damages"
                        :key="i"
                        class="flex flex-col gap-0.5 py-2"
                    >
                        <span class="font-medium"
                            >{{ $t(zones[d.zone] ?? d.zone) }} ·
                            {{ $t(types[d.type] ?? d.type) }}</span
                        >
                        <span
                            :class="
                                d.severity === 'major'
                                    ? 'text-danger'
                                    : 'text-muted-foreground'
                            "
                            >{{
                                d.severity === 'major'
                                    ? $t('Major')
                                    : $t('Minor')
                            }}<template v-if="d.note">
                                · {{ d.note }}</template
                            ></span
                        >
                    </li>
                </ul>
                <p
                    class="flex items-center gap-4 text-xs text-muted-foreground"
                >
                    <span class="flex items-center gap-1.5"
                        ><span class="size-3 rounded-sm bg-danger/35"></span
                        >{{ $t('Minor') }}</span
                    >
                    <span class="flex items-center gap-1.5"
                        ><span class="size-3 rounded-sm bg-danger"></span
                        >{{ $t('Major') }}</span
                    >
                </p>
            </div>
        </div>
    </section>
</template>
