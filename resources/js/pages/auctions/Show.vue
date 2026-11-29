<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuctionController from '@/actions/App/Http/Controllers/AuctionController';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    displayPrice,
    formatCents,
    formatDateTime,
    formatKm,
    horsepower,
    labelOf,
} from '@/lib/auction';
import type { Auction, CarOptions } from '@/types';

const props = defineProps<{
    auction: Auction;
    canEdit: boolean;
    options: CarOptions;
}>();

const page = usePage();
const lockedError = computed(
    () => (page.props.errors as Record<string, string>).auction,
);

const selected = ref(0);
const current = computed(() => props.auction.images[selected.value]);

const specs = computed(() => {
    const a = props.auction;

    return [
        ['Make', a.make],
        ['Model', a.model],
        ['Version', a.variant ?? '—'],
        [
            'First registration',
            new Intl.DateTimeFormat('en-US', {
                month: 'short',
                year: 'numeric',
            }).format(new Date(a.first_registration)),
        ],
        ['Mileage', formatKm(a.mileage_km)],
        ['Fuel', labelOf(props.options.fuel, a.fuel)],
        ['Gearbox', labelOf(props.options.transmission, a.transmission)],
        ['Power', `${a.power_kw} kW (${horsepower(a.power_kw)} hp)`],
        ['Engine', a.engine_cc ? `${a.engine_cc} cc` : '—'],
        ['Body', labelOf(props.options.body_type, a.body_type)],
        ['Color', a.color],
        ['Doors / seats', `${a.doors} / ${a.seats}`],
        ['Damaged', a.damaged ? 'Yes' : 'No'],
        ['Location', a.location],
        ...(a.vin !== undefined ? [['VIN', a.vin ?? '—']] : []),
    ];
});
</script>

<template>
    <Head :title="auction.title" />

    <div class="flex flex-col gap-8">
        <Alert v-if="lockedError" variant="destructive">
            <AlertDescription>{{ lockedError }}</AlertDescription>
        </Alert>

        <div class="grid gap-8 lg:grid-cols-[3fr_2fr]">
            <section class="flex flex-col gap-4" aria-label="Photos">
                <div class="aspect-[4/3] overflow-hidden rounded-lg bg-muted">
                    <img
                        v-if="current"
                        :src="current.url"
                        :alt="`${auction.title}, photo ${selected + 1} of ${auction.images.length}`"
                        class="size-full object-cover"
                    />
                </div>
                <div
                    v-if="auction.images.length > 1"
                    class="grid grid-cols-6 gap-2"
                >
                    <button
                        v-for="(image, index) in auction.images"
                        :key="image.id"
                        type="button"
                        class="aspect-[4/3] overflow-hidden rounded-md border-2 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        :class="
                            index === selected
                                ? 'border-foreground'
                                : 'border-transparent'
                        "
                        :aria-label="`Show photo ${index + 1}`"
                        :aria-current="index === selected"
                        @click="selected = index"
                    >
                        <img
                            :src="image.url"
                            alt=""
                            class="size-full object-cover"
                        />
                    </button>
                </div>
            </section>

            <section class="flex flex-col gap-6">
                <div class="flex flex-col gap-1">
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ auction.title }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        {{ formatKm(auction.mileage_km) }} ·
                        {{ labelOf(options.fuel, auction.fuel) }} ·
                        {{
                            labelOf(options.transmission, auction.transmission)
                        }}
                        · {{ auction.location }}
                    </p>
                </div>

                <div class="flex flex-col gap-1 rounded-lg border p-6">
                    <p class="text-sm text-muted-foreground">
                        {{
                            auction.current_price === null
                                ? 'Starting price'
                                : 'Current bid'
                        }}
                    </p>
                    <p class="text-4xl font-semibold tabular-nums">
                        {{ formatCents(displayPrice(auction)) }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        Minimum increment
                        {{ formatCents(auction.min_increment) }} · Ends
                        {{ formatDateTime(auction.ends_at) }}
                    </p>
                </div>

                <div v-if="canEdit" class="flex gap-2">
                    <Button variant="outline" as-child>
                        <Link :href="AuctionController.edit(auction.id)"
                            >Edit</Link
                        >
                    </Button>
                    <Dialog>
                        <DialogTrigger as-child>
                            <Button variant="ghost">Delete</Button>
                        </DialogTrigger>
                        <DialogContent>
                            <Form
                                v-bind="
                                    AuctionController.destroy.form(auction.id)
                                "
                                class="flex flex-col gap-6"
                                v-slot="{ processing }"
                            >
                                <DialogHeader>
                                    <DialogTitle
                                        >Delete this auction?</DialogTitle
                                    >
                                    <DialogDescription>
                                        The listing and its photos are removed.
                                        This can't be undone.
                                    </DialogDescription>
                                </DialogHeader>
                                <DialogFooter class="gap-2">
                                    <DialogClose as-child>
                                        <Button variant="secondary"
                                            >Keep it</Button
                                        >
                                    </DialogClose>
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        :disabled="processing"
                                        >Delete auction</Button
                                    >
                                </DialogFooter>
                            </Form>
                        </DialogContent>
                    </Dialog>
                </div>

                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <template v-for="[term, value] in specs" :key="term">
                        <dt class="text-muted-foreground">{{ term }}</dt>
                        <dd class="font-medium">{{ value }}</dd>
                    </template>
                </dl>
            </section>
        </div>

        <section class="flex max-w-prose flex-col gap-2">
            <h2 class="text-lg font-semibold">Description</h2>
            <p class="text-sm whitespace-pre-line">{{ auction.description }}</p>
        </section>
    </div>
</template>
