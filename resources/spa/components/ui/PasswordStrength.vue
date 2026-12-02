<script setup>
import { computed } from 'vue';
import { Check } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

/** Live checklist + 4-segment meter (tattoome-next ui/password-strength). */
const props = defineProps({ value: { type: String, default: '' } });
const RULES = [
    { label: '8+ characters', test: (v) => v.length >= 8 },
    { label: 'Uppercase', test: (v) => /[A-Z]/.test(v) },
    { label: 'Lowercase', test: (v) => /[a-z]/.test(v) },
    { label: 'Number', test: (v) => /\d/.test(v) },
];
const LEVELS = [
    { label: 'Too weak', color: 'bg-danger' },
    { label: 'Weak', color: 'bg-danger' },
    { label: 'Fair', color: 'bg-warning' },
    { label: 'Good', color: 'bg-primary' },
    { label: 'Strong', color: 'bg-success' },
];
const score = computed(() => {
    const v = props.value || '';
    const passed = RULES.filter((r) => r.test(v)).length;
    const bonus = v.length >= 12 && /[^A-Za-z0-9]/.test(v) ? 1 : 0;
    return Math.min(4, passed === 4 ? 3 + bonus : Math.max(0, passed - 1));
});
const level = computed(() => LEVELS[score.value]);
</script>

<template>
    <div v-if="value" class="animate-fade-in space-y-2 pt-1" aria-live="polite">
        <div class="flex items-center gap-3">
            <div class="flex flex-1 gap-1">
                <span v-for="i in 4" :key="i" :class="cn('h-1.5 flex-1 rounded-full bg-muted transition-colors duration-300', i - 1 < Math.max(1, score) && level.color)" />
            </div>
            <span class="w-16 text-right text-xs font-semibold text-muted-foreground">{{ level.label }}</span>
        </div>
        <ul class="flex flex-wrap gap-x-3 gap-y-1">
            <li v-for="r in RULES" :key="r.label" :class="cn('flex items-center gap-1 text-xs transition-colors', r.test(value) ? 'text-success' : 'text-muted-foreground')">
                <Check :class="cn('size-3 transition-transform', r.test(value) ? 'scale-100' : 'scale-0')" />
                {{ r.label }}
            </li>
        </ul>
    </div>
</template>
