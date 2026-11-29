<script setup lang="ts">
import SiteHeader from '@/components/SiteHeader.vue';
import { Toaster } from '@/components/ui/sonner';
</script>

<template>
    <div class="min-h-svh bg-background text-foreground">
        <SiteHeader />
        <!-- One centered container for header, banner and content (DESIGN.md). -->
        <main class="mx-auto max-w-6xl px-4 py-8">
            <slot />
        </main>
        <Toaster />
    </div>
</template>
