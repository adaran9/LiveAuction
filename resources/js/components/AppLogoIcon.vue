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
        <!-- A rising bid: arrow up inside a circle. -->
        <path
            fill-rule="evenodd"
            d="M20 2a18 18 0 1 0 0 36 18 18 0 0 0 0-36Zm0 8 10 11h-6.5v9h-7v-9H10l10-11Z"
        />
    </svg>
</template>
