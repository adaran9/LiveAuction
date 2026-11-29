<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 40"
        :class="className"
        v-bind="$attrs"
        aria-hidden="true"
    >
        <!-- LiveAuction mark: a car, side view. -->
        <path
            fill-rule="evenodd"
            d="M5 27v-2.4c0-1.1.7-2 1.8-2.3l2.8-.8 2.8-5.6c.7-1.4 2.1-2.3 3.7-2.3h7.8c1.6 0 3 .9 3.7 2.3l2.8 5.6 2.8.8c1.1.3 1.8 1.2 1.8 2.3V27c0 .6-.4 1-1 1h-1.8a3.8 3.8 0 0 0-7.4 0h-9.6a3.8 3.8 0 0 0-7.4 0H6c-.6 0-1-.4-1-1Zm8.6-5.8 1.9-4c.3-.6.9-1 1.6-1h2.1v5Zm7.2-5h2.1c.7 0 1.3.4 1.6 1l1.9 4h-5.6ZM8.9 28.3a2.6 2.6 0 1 0 5.2 0 2.6 2.6 0 1 0-5.2 0Zm17 0a2.6 2.6 0 1 0 5.2 0 2.6 2.6 0 1 0-5.2 0Z"
        />
    </svg>
</template>
