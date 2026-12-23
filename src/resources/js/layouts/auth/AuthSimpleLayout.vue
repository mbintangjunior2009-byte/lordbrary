<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-8">
                <!-- Brand block -->
                <div class="flex flex-col items-center gap-4">
                    <Link :href="route('home')" class="flex flex-col items-center gap-3 no-underline">
                        <!-- Pixel book icon -->
                        <div class="flex h-12 w-12 items-center justify-center bg-primary text-primary-foreground">
                            <AppLogoIcon class="size-10 fill-current text-white" />
                        </div>
                        <!-- Pixel app name -->
                        <span class="pixel-heading pixel-heading-sm text-primary">Perpus Massaid</span>
                    </Link>

                    <div class="space-y-2 text-center">
                        <h1 class="text-xl font-semibold">{{ title }}</h1>
                        <p class="text-center text-sm text-muted-foreground">{{ description }}</p>
                    </div>
                </div>

                <slot />
            </div>
        </div>
    </div>
</template>
