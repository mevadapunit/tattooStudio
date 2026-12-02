<script setup>
import { ArrowLeft, ArrowRight, ThumbsUp } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

/** Previous / next stop links at the foot of each stop. [anchorId, label] */
defineProps({ prev: { type: Array, default: null }, next: { type: Array, default: null }, done: { type: Array, default: null } });
const cls = 'h-auto min-h-9 max-w-full whitespace-normal py-1.5 text-left';
</script>

<template>
    <nav aria-label="Tour steps" class="flex flex-wrap items-center gap-2 border-t pt-5">
        <Button v-if="prev" :href="`#${prev[0]}`" variant="ghost" :class="cls"><ArrowLeft /> {{ prev[1] }}</Button>
        <Button v-if="next" :href="`#${next[0]}`" variant="soft" :class="[cls, 'ml-auto']">{{ next[1] }} <ArrowRight /></Button>
        <Button v-if="done" :href="`#${done[0]}`" :class="[cls, 'ml-auto']"><ThumbsUp /> {{ done[1] }}</Button>
    </nav>
</template>
