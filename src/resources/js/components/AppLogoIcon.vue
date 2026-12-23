<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    className?: HTMLAttributes['class'];
}

defineProps<Props>();
</script>

<!--
  Pixel-art book icon (8×8 grid, 5px per cell = 40×40 viewBox).
  Drawn entirely with <rect> elements so every edge stays pixel-sharp.
-->
<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 40"
        :class="className"
        v-bind="$attrs"
        aria-hidden="true"
    >
        <!-- Book spine -->
        <rect x="5"  y="4"  width="5"  height="32" fill="currentColor" />
        <!-- Book cover back -->
        <rect x="10" y="4"  width="25" height="32" fill="currentColor" opacity="0.55" />
        <!-- Book cover front top / bottom bar -->
        <rect x="10" y="4"  width="25" height="4"  fill="currentColor" />
        <rect x="10" y="32" width="25" height="4"  fill="currentColor" />
        <!-- Pages (white gap) -->
        <rect x="11" y="8"  width="23" height="24" fill="white"         opacity="0.25" />
        <!-- Page lines (pixel lines) -->
        <rect x="13" y="12" width="18" height="2"  fill="currentColor"  opacity="0.70" />
        <rect x="13" y="17" width="14" height="2"  fill="currentColor"  opacity="0.70" />
        <rect x="13" y="22" width="16" height="2"  fill="currentColor"  opacity="0.70" />
        <rect x="13" y="27" width="10" height="2"  fill="currentColor"  opacity="0.70" />
    </svg>
</template>
