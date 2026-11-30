<script setup lang="ts">
import { BadgeCheck } from '@lucide/vue';
</script>

<template>
    <span class="inline-flex items-center gap-1 text-xs font-medium text-brand">
        <BadgeCheck class="size-4" aria-hidden="true" />
        {{ $t('Verified seller') }}
    </span>
</template>
