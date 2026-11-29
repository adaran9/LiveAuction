import type { MaybeRefOrGetter } from 'vue';
import { computed, onUnmounted, ref, toValue } from 'vue';

const pad = (n: number) => String(n).padStart(2, '0');

/** 2d 03h 14m · 3h 05m 09s · 4m 07s */
export function formatRemaining(ms: number): string {
    const total = Math.floor(ms / 1000);
    const days = Math.floor(total / 86_400);
    const hours = Math.floor((total % 86_400) / 3_600);
    const minutes = Math.floor((total % 3_600) / 60);
    const seconds = total % 60;

    if (days > 0) {
        return `${days}d ${pad(hours)}h ${pad(minutes)}m`;
    }

    if (hours > 0) {
        return `${hours}h ${pad(minutes)}m ${pad(seconds)}s`;
    }

    return `${minutes}m ${pad(seconds)}s`;
}

/**
 * Time left until `endsAt`, ticking every second on the server's clock
 * (`serverNow` corrects a visitor's wrong system time).
 */
export function useCountdown(
    endsAt: MaybeRefOrGetter<string>,
    serverNow: string,
) {
    const skew = new Date(serverNow).getTime() - Date.now();
    const now = ref(Date.now() + skew);
    const timer = setInterval(() => (now.value = Date.now() + skew), 1000);
    onUnmounted(() => clearInterval(timer));

    const remaining = computed(() =>
        Math.max(0, new Date(toValue(endsAt)).getTime() - now.value),
    );

    return {
        remaining,
        label: computed(() => formatRemaining(remaining.value)),
        lastMinute: computed(
            () => remaining.value > 0 && remaining.value <= 60_000,
        ),
        done: computed(() => remaining.value === 0),
    };
}
