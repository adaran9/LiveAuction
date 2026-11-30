<script setup lang="ts">
// "Live" in the brand colour, "Auction" in the text colour; `onDark` for the navy footer.
defineProps<{ onDark?: boolean }>();
</script>

<template>
    <span
        class="font-display leading-none font-bold tracking-tight whitespace-nowrap"
        aria-label="LiveAuction"
        ><span :class="onDark ? 'text-brand-on-navy' : 'text-wordmark'"
            >Live</span
        ><span :class="onDark ? 'text-white' : 'text-foreground'"
            >Auction</span
        ></span
    >
</template>
