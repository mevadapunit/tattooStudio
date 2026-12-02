<script setup>
defineProps({ percent: { type: Number, default: 0 } });
</script>

<template>
    <div class="h-2 w-full overflow-hidden rounded-full bg-muted" role="progressbar" :aria-valuenow="percent" aria-valuemin="0" aria-valuemax="100">
        <div class="h-full rounded-full bg-primary transition-[width] duration-700 ease-out" :style="{ width: `${percent}%` }" />
    </div>
</template>
