<script setup lang="ts">
import SiteFooter from '@/components/SiteFooter.vue';
import SiteHeader from '@/components/SiteHeader.vue';
import { Toaster } from '@/components/ui/sonner';
</script>

<template>
    <div
        class="flex min-h-svh flex-col overflow-x-clip bg-background text-foreground"
    >
        <SiteHeader />
        <!-- One centered container for header, banner and content (DESIGN.md). -->
        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
            <slot />
        </main>
        <SiteFooter />
        <Toaster />
    </div>
</template>
