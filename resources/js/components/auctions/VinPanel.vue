<script setup lang="ts">
import { ref } from 'vue';
import VinController from '@/actions/App/Http/Controllers/VinController';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    auctionId: number;
    vin: string;
    decoded: {
        valid: boolean;
        maker: string | null;
        region: string | null;
        year: number | null;
        checkDigit: boolean | null;
    };
}>();

type Details = Record<
    | 'make'
    | 'model'
    | 'model_year'
    | 'body'
    | 'engine_l'
    | 'fuel'
    | 'plant_country',
    string | null
>;

const details = ref<Details | null>(null);
const error = ref<string | null>(null);
const loading = ref(false);

// Asked on demand only: the VIN leaves our server for NHTSA when the viewer clicks.
async function lookup() {
    loading.value = true;
    error.value = null;
    try {
        const response = await fetch(VinController.show.url(props.auctionId), {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        const body = await response.json();
        if (response.ok) {
            details.value = body;
        } else {
            error.value = body.message ?? 'Error';
        }
    } catch {
        error.value = 'The NHTSA service is not available right now.';
    } finally {
        loading.value = false;
    }
}

const labels: Record<keyof Details, string> = {
    make: 'Make',
    model: 'Model',
    model_year: 'Model year',
    body: 'Body',
    engine_l: 'Engine (l)',
    fuel: 'Fuel',
    plant_country: 'Built in',
};
</script>

<template>
    <section
        class="flex flex-col gap-4 rounded-md border bg-card p-6"
        aria-labelledby="vin-check"
    >
        <h2 id="vin-check" class="text-lg font-semibold">
            {{ $t('VIN check') }}
        </h2>
        <p class="font-mono text-sm tracking-wider">{{ vin }}</p>
        <p v-if="!decoded.valid" class="text-sm text-danger">
            {{ $t('This VIN does not have a valid format.') }}
        </p>
        <dl v-else class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
            <dt class="text-muted-foreground">{{ $t('Manufacturer') }}</dt>
            <dd>{{ decoded.maker ?? $t('Unknown') }}</dd>
            <dt class="text-muted-foreground">{{ $t('Region') }}</dt>
            <dd>{{ decoded.region ? $t(decoded.region) : '—' }}</dd>
            <dt class="text-muted-foreground">{{ $t('Model year') }}</dt>
            <dd>{{ decoded.year ?? '—' }}</dd>
            <dt class="text-muted-foreground">{{ $t('Check digit') }}</dt>
            <dd>
                {{
                    decoded.checkDigit
                        ? $t('Correct')
                        : $t('Does not match (optional outside North America)')
                }}
            </dd>
        </dl>
        <div v-if="decoded.valid && !details" class="flex flex-col gap-2">
            <div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="loading"
                    @click="lookup"
                    >{{ $t('Full details from NHTSA') }}</Button
                >
            </div>
            <p class="text-xs text-muted-foreground">
                {{
                    $t(
                        'Sends the VIN to the US NHTSA database. Best for cars built for the US market.',
                    )
                }}
            </p>
            <p v-if="error" class="text-sm text-danger">{{ $t(error) }}</p>
        </div>
        <dl
            v-if="details"
            class="grid grid-cols-2 gap-x-4 gap-y-2 border-t pt-4 text-sm"
        >
            <template v-for="(label, key) in labels" :key="key">
                <dt class="text-muted-foreground">{{ $t(label) }}</dt>
                <dd>{{ details[key] ?? '—' }}</dd>
            </template>
        </dl>
    </section>
</template>
