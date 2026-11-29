<script setup lang="ts">
import SiteHeader from '@/components/SiteHeader.vue';
import { Toaster } from '@/components/ui/sonner';
</script>

<template>
    <div class="min-h-svh bg-background text-foreground">
        <SiteHeader />
        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <slot />
        </main>
        <Toaster />
    </div>
</template>
