<script setup>
/** Status tabs above a list. options: [{ value, label, count? }] */
const model = defineModel({ type: [String, Number], default: 'all' });
defineProps({ options: { type: Array, required: true }, label: { type: String, default: 'Filter' } });
</script>

<template>
    <div role="tablist" :aria-label="label" class="scrollbar-pretty flex max-w-full overflow-x-auto rounded-lg border bg-muted/60 p-0.5">
        <button
            v-for="o in options"
            :key="o.value"
            type="button"
            role="tab"
            :aria-selected="model === o.value"
            :class="['inline-flex h-7 shrink-0 items-center gap-1.5 rounded-md px-2.5 text-[13px] font-medium text-muted-foreground transition-all hover:text-foreground', model === o.value && 'bg-card text-foreground shadow-sm']"
            @click="model = o.value"
        >
            {{ o.label }}
            <span v-if="o.count != null" class="tabular rounded bg-muted px-1 text-[11px] text-muted-foreground">{{ Number(o.count).toLocaleString() }}</span>
        </button>
    </div>
</template>
