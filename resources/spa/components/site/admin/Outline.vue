<script setup>
import { LayoutTemplate } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';
import AddBlock from './AddBlock.vue';
import OutlineList from './OutlineList.vue';

// Outline of the page: every block in order, nested like on the page. Click a block to edit it; hover for
// move / copy / delete; "+" adds a block in that place. Between top-level sections, "Add section here".
defineProps({ blocks: { type: Array, required: true }, selected: { type: String, default: null }, hovered: { type: String, default: null }, actions: { type: Object, required: true } });
</script>

<template>
    <div class="py-2">
        <p v-if="!blocks.length" class="px-4 py-6 text-center text-sm text-muted-foreground">This page has no content yet.</p>
        <OutlineList :list="blocks" parent="" :depth="0" :selected="selected" :hovered="hovered" :actions="actions" />
        <div class="space-y-1 px-3 pt-2">
            <Button variant="outline" size="sm" class="h-7 w-full text-xs" @click="actions.library(blocks.length)"><LayoutTemplate /> Add section</Button>
            <div class="flex justify-center"><AddBlock compact label="Add single block" @add="actions.add('', blocks.length, $event)" /></div>
        </div>
    </div>
</template>
