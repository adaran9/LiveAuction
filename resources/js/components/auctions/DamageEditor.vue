<script setup lang="ts">
import { computed, ref } from 'vue';
import AppSelect from '@/components/AppSelect.vue';
import DamageMap from '@/components/auctions/DamageMap.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { CarOptions, Damage } from '@/types';

// Rows submit as damages[i][zone|type|severity|note]; the map previews them.
const props = defineProps<{
    options: CarOptions;
    initial: Damage[];
    errors: Record<string, string | undefined>;
}>();

let nextKey = 0;
const rows = ref(props.initial.map((d) => ({ ...d, key: nextKey++ })));

const add = () =>
    rows.value.push({
        zone: '',
        type: '',
        severity: 'minor',
        note: null,
        key: nextKey++,
    });
const remove = (key: number) =>
    (rows.value = rows.value.filter((r) => r.key !== key));

const zoneLabels = computed(() =>
    Object.fromEntries(
        props.options.damage_zone.map((o) => [o.value, o.label]),
    ),
);
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="flex flex-col gap-6 sm:flex-row">
            <DamageMap :damages="rows" :labels="zoneLabels" />
            <div class="flex flex-1 flex-col gap-3">
                <p v-if="!rows.length" class="text-sm text-muted-foreground">
                    {{
                        $t(
                            'No damage added. Add each scratch, dent or other damage so buyers know the condition.',
                        )
                    }}
                </p>
                <div
                    v-for="(row, i) in rows"
                    :key="row.key"
                    class="grid gap-2 rounded-md border p-3 sm:grid-cols-[1fr_1fr_auto]"
                >
                    <AppSelect
                        v-model="row.zone"
                        :name="`damages[${i}][zone]`"
                        :aria-label="$t('Zone')"
                        :placeholder="$t('Zone')"
                        :options="
                            options.damage_zone.map((o) => ({
                                ...o,
                                label: $t(o.label),
                            }))
                        "
                    />
                    <AppSelect
                        v-model="row.type"
                        :name="`damages[${i}][type]`"
                        :aria-label="$t('Type')"
                        :placeholder="$t('Type')"
                        :options="
                            options.damage_type.map((o) => ({
                                ...o,
                                label: $t(o.label),
                            }))
                        "
                    />
                    <AppSelect
                        :model-value="row.severity"
                        :name="`damages[${i}][severity]`"
                        :aria-label="$t('Severity')"
                        :options="
                            options.damage_severity.map((o) => ({
                                ...o,
                                label: $t(o.label),
                            }))
                        "
                        @update:model-value="
                            row.severity = $event as 'minor' | 'major'
                        "
                    />
                    <Input
                        :model-value="row.note ?? ''"
                        :name="`damages[${i}][note]`"
                        :placeholder="$t('Note (optional)')"
                        @update:model-value="row.note = String($event) || null"
                        maxlength="200"
                        class="sm:col-span-2"
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="remove(row.key)"
                        >{{ $t('Remove') }}</Button
                    >
                    <InputError
                        class="sm:col-span-3"
                        :message="
                            errors[`damages.${i}.zone`] ??
                            errors[`damages.${i}.type`] ??
                            errors[`damages.${i}.severity`]
                        "
                    />
                </div>
                <div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="add"
                        >{{ $t('Add damage') }}</Button
                    >
                </div>
            </div>
        </div>
    </div>
</template>
