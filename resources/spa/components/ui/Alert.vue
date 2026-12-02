<script setup>
import { computed } from 'vue';
import { CircleAlert, CircleCheck, Info, TriangleAlert } from 'lucide-vue-next';

const props = defineProps({ tone: { type: String, default: 'info' }, title: { type: String, default: null } });

const STYLES = {
    info: { box: 'border-primary/25 bg-primary-soft', icon: Info, iconClass: 'text-primary' },
    success: { box: 'border-success/30 bg-success-soft', icon: CircleCheck, iconClass: 'text-success' },
    warning: { box: 'border-warning/40 bg-warning-soft', icon: TriangleAlert, iconClass: 'text-warning' },
    danger: { box: 'border-danger/30 bg-danger-soft', icon: CircleAlert, iconClass: 'text-danger' },
};
const s = computed(() => STYLES[props.tone] ?? STYLES.info);
</script>

<template>
    <div :role="tone === 'danger' ? 'alert' : 'status'" :class="['flex animate-rise flex-wrap gap-3 rounded-xl border p-3.5 text-sm text-foreground sm:flex-nowrap', s.box]">
        <component :is="s.icon" :class="['mt-0.5 size-[18px] shrink-0', s.iconClass]" />
        <div class="min-w-0 flex-1 basis-[calc(100%-2.5rem)] space-y-0.5 sm:basis-auto">
            <p v-if="title" class="font-semibold">{{ title }}</p>
            <div v-if="$slots.default" class="text-foreground/80"><slot /></div>
        </div>
        <div v-if="$slots.action" class="ml-[30px] shrink-0 sm:ml-0"><slot name="action" /></div>
    </div>
</template>
