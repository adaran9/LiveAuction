<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import Wordmark from '@/components/Wordmark.vue';
</script>

<template>
    <div
        class="flex aspect-square size-8 items-center justify-center rounded-md bg-brand text-brand-foreground"
    >
        <AppLogoIcon class="size-6 fill-current text-white" />
    </div>
    <div class="ml-1 grid flex-1 text-left">
        <Wordmark class="truncate text-lg" />
    </div>
</template>
