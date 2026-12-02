<script setup>
import { computed } from 'vue';
import { Moon, Sun } from 'lucide-vue-next';
import { useTheme } from '@/lib/theme';

/** Compact icon button that flips between light and dark. */
const { resolved, setTheme } = useTheme();
const dark = computed(() => resolved.value === 'dark');
</script>

<template>
    <button
        type="button"
        :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'"
        class="relative grid size-10 place-items-center rounded-full text-foreground/80 transition-colors hover:bg-muted hover:text-foreground"
        @click="setTheme(dark ? 'light' : 'dark')"
    >
        <Sun :class="['size-[18px] transition-all duration-300', dark ? 'rotate-90 scale-0' : 'rotate-0 scale-100']" />
        <Moon :class="['absolute size-[18px] transition-all duration-300', dark ? 'rotate-0 scale-100' : '-rotate-90 scale-0']" />
    </button>
</template>
