<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';

interface Props {
    class?: string;
}

defineProps<Props>();
</script>

<template>
    <!-- Pixel book icon block -->
    <div class="flex aspect-square size-8 items-center justify-center bg-sidebar-primary text-sidebar-primary-foreground">
        <AppLogoIcon class="size-5 fill-current text-white dark:text-white" />
    </div>
    <div class="ml-2 grid flex-1 text-left leading-none">
        <span class="pixel-heading pixel-heading-xs truncate text-sidebar-primary-foreground">Perpus</span>
        <span class="pixel-heading pixel-heading-xs truncate text-sidebar-primary-foreground/70">Massaid</span>
    </div>
</template>
