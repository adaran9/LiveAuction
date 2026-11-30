<script setup lang="ts">
import { computed } from 'vue';
import { Form } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import AppSelect from '@/components/AppSelect.vue';
import DamageEditor from '@/components/auctions/DamageEditor.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { fromLocalInput, toLocalInput } from '@/lib/auction';
import type { Auction, CarOptions } from '@/types';

const props = defineProps<{
    form: { action: string; method: 'get' | 'post' };
    options: CarOptions;
    countries: Record<string, string>;
    auction?: Auction;
    submitLabel: string;
}>();

const a = props.auction;

const equipmentGroups = computed(() => {
    const groups = new Map<string, { value: string; label: string }[]>();
    for (const item of props.options.equipment) {
        groups.set(item.group, [...(groups.get(item.group) ?? []), item]);
    }
    return [...groups.entries()];
});
// Prices are cents on the server; the form works in whole dollars.
const dollars = (cents?: number) =>
    cents === undefined ? undefined : cents / 100;

const transform = (data: Record<string, unknown>) => ({
    ...data,
    ends_at: fromLocalInput(String(data.ends_at ?? '')),
});

const firstImageError = (errors: Record<string, string>) =>
    errors.images ??
    Object.entries(errors).find(([key]) => key.startsWith('images.'))?.[1];

const textareaClass =
    'min-h-32 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const selects = [
    { name: 'fuel', label: 'Fuel', items: props.options.fuel },
    {
        name: 'transmission',
        label: 'Gearbox',
        items: props.options.transmission,
    },
    { name: 'body_type', label: 'Body', items: props.options.body_type },
] as const;
</script>

<template>
    <Form
        v-bind="form"
        :transform="transform"
        class="flex flex-col gap-8 rounded-md border bg-card p-6 sm:p-8"
        v-slot="{ errors, processing }"
    >
        <InputError :message="errors.auction" />

        <section
            class="flex flex-col gap-6 border-t pt-8 first-of-type:border-t-0 first-of-type:pt-0"
        >
            <h2 class="text-lg font-semibold">
                {{ $t('Car') }}
            </h2>

            <div class="grid gap-6 sm:grid-cols-3">
                <div class="grid gap-2">
                    <Label for="make">{{ $t('Make') }}</Label>
                    <Input
                        id="make"
                        name="make"
                        :default-value="a?.make"
                        required
                    />
                    <InputError :message="errors.make" />
                </div>
                <div class="grid gap-2">
                    <Label for="model">{{ $t('Model') }}</Label>
                    <Input
                        id="model"
                        name="model"
                        :default-value="a?.model"
                        required
                    />
                    <InputError :message="errors.model" />
                </div>
                <div class="grid gap-2">
                    <Label for="variant">{{ $t('Version (optional)') }}</Label>
                    <Input
                        id="variant"
                        name="variant"
                        :default-value="a?.variant ?? undefined"
                    />
                    <InputError :message="errors.variant" />
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-3">
                <div class="grid gap-2">
                    <Label for="first_registration">{{
                        $t('First registration')
                    }}</Label>
                    <Input
                        id="first_registration"
                        name="first_registration"
                        type="date"
                        :default-value="a?.first_registration.slice(0, 10)"
                        required
                    />
                    <InputError :message="errors.first_registration" />
                </div>
                <div class="grid gap-2">
                    <Label for="mileage_km">{{ $t('Mileage (km)') }}</Label>
                    <Input
                        id="mileage_km"
                        name="mileage_km"
                        type="number"
                        min="0"
                        step="1"
                        :default-value="a?.mileage_km"
                        required
                    />
                    <InputError :message="errors.mileage_km" />
                </div>
                <div class="grid gap-2">
                    <Label for="color">{{ $t('Color') }}</Label>
                    <Input
                        id="color"
                        name="color"
                        :default-value="a?.color"
                        required
                    />
                    <InputError :message="errors.color" />
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-3">
                <div
                    v-for="select in selects"
                    :key="select.name"
                    class="grid gap-2"
                >
                    <Label :for="select.name">{{ $t(select.label) }}</Label>
                    <AppSelect
                        :id="select.name"
                        :name="select.name"
                        required
                        :options="[...select.items]"
                        :placeholder="$t('Choose')"
                        :default-value="a ? String(a[select.name]) : ''"
                    />
                    <InputError :message="errors[select.name]" />
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-4">
                <div class="grid gap-2">
                    <Label for="power_kw">{{ $t('Power (kW)') }}</Label>
                    <Input
                        id="power_kw"
                        name="power_kw"
                        type="number"
                        min="1"
                        step="1"
                        :default-value="a?.power_kw"
                        required
                    />
                    <InputError :message="errors.power_kw" />
                </div>
                <div class="grid gap-2">
                    <Label for="engine_cc">{{
                        $t('Engine (cc, optional)')
                    }}</Label>
                    <Input
                        id="engine_cc"
                        name="engine_cc"
                        type="number"
                        min="50"
                        step="1"
                        :default-value="a?.engine_cc ?? undefined"
                    />
                    <InputError :message="errors.engine_cc" />
                </div>
                <div class="grid gap-2">
                    <Label for="doors">{{ $t('Doors') }}</Label>
                    <Input
                        id="doors"
                        name="doors"
                        type="number"
                        min="1"
                        max="6"
                        :default-value="a?.doors ?? 5"
                        required
                    />
                    <InputError :message="errors.doors" />
                </div>
                <div class="grid gap-2">
                    <Label for="seats">{{ $t('Seats') }}</Label>
                    <Input
                        id="seats"
                        name="seats"
                        type="number"
                        min="1"
                        max="9"
                        :default-value="a?.seats ?? 5"
                        required
                    />
                    <InputError :message="errors.seats" />
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-3">
                <div class="grid gap-2">
                    <Label for="vin">{{
                        $t('VIN (optional, shown to logged-in users)')
                    }}</Label>
                    <Input
                        id="vin"
                        name="vin"
                        maxlength="17"
                        :default-value="a?.vin ?? undefined"
                    />
                    <InputError :message="errors.vin" />
                </div>
                <div class="grid gap-2">
                    <Label for="location">{{ $t('City') }}</Label>
                    <Input
                        id="location"
                        name="location"
                        :placeholder="$t('City, country')"
                        :default-value="a?.location"
                        required
                    />
                    <InputError :message="errors.location" />
                </div>
                <div class="grid gap-2">
                    <Label for="country">{{ $t('Country') }}</Label>
                    <AppSelect
                        id="country"
                        name="country"
                        required
                        :placeholder="$t('Choose')"
                        :default-value="a?.country ?? ''"
                        :options="
                            Object.entries(countries).map(([value, label]) => ({
                                value,
                                label: $t(label),
                            }))
                        "
                    />
                    <InputError :message="errors.country" />
                </div>
            </div>

            <Label class="flex items-center gap-3">
                <Checkbox
                    name="damaged"
                    value="1"
                    :default-value="a?.damaged ?? false"
                />
                <span>{{ $t('The car has damage') }}</span>
            </Label>
        </section>

        <section
            class="flex flex-col gap-6 border-t pt-8 first-of-type:border-t-0 first-of-type:pt-0"
        >
            <h2 class="text-lg font-semibold">{{ $t('Equipment') }}</h2>
            <div class="grid gap-6 sm:grid-cols-2">
                <fieldset
                    v-for="[group, items] in equipmentGroups"
                    :key="group"
                    class="flex flex-col gap-2"
                >
                    <legend class="mb-1 font-medium">{{ $t(group) }}</legend>
                    <Label
                        v-for="item in items"
                        :key="item.value"
                        class="flex items-center gap-3 font-normal"
                    >
                        <Checkbox
                            name="equipment[]"
                            :value="item.value"
                            :default-value="
                                a?.equipment?.includes(item.value) ?? false
                            "
                        />
                        <span>{{ $t(item.label) }}</span>
                    </Label>
                </fieldset>
            </div>
            <InputError :message="errors.equipment" />
        </section>

        <section
            class="flex flex-col gap-6 border-t pt-8 first-of-type:border-t-0 first-of-type:pt-0"
        >
            <h2 class="text-lg font-semibold">
                {{ $t('Condition report') }}
            </h2>
            <DamageEditor
                :options="options"
                :initial="a?.damages ?? []"
                :errors="errors"
            />
        </section>

        <section
            class="flex flex-col gap-6 border-t pt-8 first-of-type:border-t-0 first-of-type:pt-0"
        >
            <h2 class="text-lg font-semibold">
                {{ $t('Description') }}
            </h2>
            <div class="grid gap-2">
                <Label for="title">{{ $t('Title (optional)') }}</Label>
                <Input
                    id="title"
                    name="title"
                    :placeholder="$t('Make, model and version if left empty')"
                    :default-value="a?.title"
                />
                <InputError :message="errors.title" />
            </div>
            <div class="grid gap-2">
                <Label for="description">{{ $t('Description') }}</Label>
                <textarea
                    id="description"
                    name="description"
                    :class="textareaClass"
                    :value="a?.description"
                    required
                />
                <InputError :message="errors.description" />
            </div>
        </section>

        <section
            class="flex flex-col gap-6 border-t pt-8 first-of-type:border-t-0 first-of-type:pt-0"
        >
            <h2 class="text-lg font-semibold">
                {{ $t('Photos') }}
            </h2>

            <div
                v-if="a?.images.length"
                class="grid grid-cols-3 gap-4 sm:grid-cols-4"
            >
                <Label
                    v-for="image in a.images"
                    :key="image.id"
                    class="flex flex-col items-start gap-2"
                >
                    <img
                        :src="image.url"
                        alt=""
                        class="aspect-[4/3] w-full rounded-md object-cover"
                    />
                    <span class="flex items-center gap-2 font-normal">
                        <Checkbox
                            name="remove_images[]"
                            :value="String(image.id)"
                        />
                        {{ $t('Remove') }}
                    </span>
                </Label>
            </div>

            <div class="grid gap-2">
                <Label for="images">{{
                    a ? $t('Add photos') : $t('Photos')
                }}</Label>
                <Input
                    id="images"
                    name="images[]"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    :required="!a"
                />
                <p class="text-sm text-muted-foreground">
                    {{
                        $t(
                            '1 to 12 photos in total, JPG, PNG or WebP, up to 5 MB each. The first photo is the cover.',
                        )
                    }}
                </p>
                <InputError :message="firstImageError(errors)" />
            </div>
        </section>

        <section
            class="flex flex-col gap-6 border-t pt-8 first-of-type:border-t-0 first-of-type:pt-0"
        >
            <h2 class="text-lg font-semibold">
                {{ $t('Auction') }}
            </h2>
            <div class="grid gap-6 sm:grid-cols-3">
                <div class="grid gap-2">
                    <Label for="starting_price">{{
                        $t('Starting price ($)')
                    }}</Label>
                    <Input
                        id="starting_price"
                        name="starting_price"
                        type="number"
                        min="1"
                        step="1"
                        inputmode="numeric"
                        :default-value="dollars(a?.starting_price)"
                        required
                    />
                    <InputError :message="errors.starting_price" />
                </div>
                <div class="grid gap-2">
                    <Label for="min_increment">{{
                        $t('Minimum increment ($)')
                    }}</Label>
                    <Input
                        id="min_increment"
                        name="min_increment"
                        type="number"
                        min="1"
                        step="1"
                        inputmode="numeric"
                        :default-value="dollars(a?.min_increment) ?? 100"
                        required
                    />
                    <InputError :message="errors.min_increment" />
                </div>
                <div class="grid gap-2">
                    <Label for="ends_at">{{ $t('Ends at (your time)') }}</Label>
                    <Input
                        id="ends_at"
                        name="ends_at"
                        type="datetime-local"
                        :default-value="a ? toLocalInput(a.ends_at) : undefined"
                        required
                    />
                    <InputError :message="errors.ends_at" />
                </div>
            </div>
            <div class="grid gap-6 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="reserve_price">{{
                        $t('Reserve price ($, optional)')
                    }}</Label>
                    <Input
                        id="reserve_price"
                        name="reserve_price"
                        type="number"
                        min="1"
                        step="1"
                        inputmode="numeric"
                        :default-value="dollars(a?.reserve_price ?? undefined)"
                    />
                    <p class="text-sm text-muted-foreground">
                        {{
                            $t(
                                "Never shown to buyers. Below it at the end, the car isn't sold.",
                            )
                        }}
                    </p>
                    <InputError :message="errors.reserve_price" />
                </div>
                <div class="grid gap-2">
                    <Label for="buy_now_price">{{
                        $t('Buy now price ($, optional)')
                    }}</Label>
                    <Input
                        id="buy_now_price"
                        name="buy_now_price"
                        type="number"
                        min="1"
                        step="1"
                        inputmode="numeric"
                        :default-value="dollars(a?.buy_now_price ?? undefined)"
                    />
                    <p class="text-sm text-muted-foreground">
                        {{
                            $t(
                                'Shown to buyers. Buying at this price ends the auction.',
                            )
                        }}
                    </p>
                    <InputError :message="errors.buy_now_price" />
                </div>
            </div>
        </section>

        <div>
            <Button type="submit" :disabled="processing">{{
                submitLabel
            }}</Button>
        </div>
    </Form>
</template>
