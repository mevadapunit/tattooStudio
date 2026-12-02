<script setup>
import Skeleton from '@/components/ui/Skeleton.vue';

defineProps({ cards: { type: Number, default: 2 } });
</script>

<template>
    <div class="space-y-6" aria-busy="true">
        <div class="space-y-2">
            <Skeleton class="h-3.5 w-32" />
            <Skeleton class="h-8 w-64 max-w-full" />
        </div>
        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
            <div class="space-y-6">
                <Skeleton v-for="i in cards" :key="i" class="h-56 rounded-xl" />
            </div>
            <Skeleton class="h-72 rounded-xl" />
        </div>
    </div>
</template>
