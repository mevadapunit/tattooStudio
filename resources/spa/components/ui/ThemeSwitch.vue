<script setup>
import { Monitor, Moon, Sun } from 'lucide-vue-next';
import { useTheme } from '@/lib/theme';

/** Segmented light / dark / system switch. */
const { theme, setTheme } = useTheme();
const OPTIONS = [
    { value: 'light', label: 'Light', icon: Sun },
    { value: 'dark', label: 'Dark', icon: Moon },
    { value: 'system', label: 'System', icon: Monitor },
];
</script>

<template>
    <div role="radiogroup" aria-label="Theme" class="inline-flex rounded-full border bg-muted/60 p-0.5">
        <button
            v-for="o in OPTIONS"
            :key="o.value"
            type="button"
            role="radio"
            :aria-checked="theme === o.value"
            :aria-label="o.label"
            :title="o.label"
            :class="['grid size-7 place-items-center rounded-full text-muted-foreground transition-all', theme === o.value && 'bg-card text-foreground shadow-sm']"
            @click.stop="setTheme(o.value)"
        >
            <component :is="o.icon" class="size-3.5" />
        </button>
    </div>
</template>
