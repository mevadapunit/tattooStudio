<script setup>
/**
 * Label / value grid for detail panels. items: [{ label, value, full? }]; a slot named
 * `value-<label>` overrides one value.
 */
defineProps({ items: { type: Array, required: true }, columns: { type: Number, default: 2 } });
</script>

<template>
    <dl :class="['grid gap-x-6 gap-y-4', columns === 2 && 'sm:grid-cols-2', columns === 3 && 'sm:grid-cols-2 lg:grid-cols-3']">
        <div v-for="it in items" :key="it.label" :class="['min-w-0', it.full && 'sm:col-span-full']">
            <dt class="text-xs font-medium text-muted-foreground">{{ it.label }}</dt>
            <dd class="mt-0.5 break-words text-sm">
                <slot :name="`value-${it.label}`" :item="it">
                    <template v-if="it.value !== null && it.value !== undefined && it.value !== ''">{{ it.value }}</template>
                    <span v-else class="text-muted-foreground">—</span>
                </slot>
            </dd>
        </div>
    </dl>
</template>
