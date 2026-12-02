<script setup>
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

/** Repeating items (buttons, images, questions…) with add / move / remove. Slot: { item, update(next) }. */
const props = defineProps({ items: { type: Array, default: () => [] }, make: { type: Function, required: true } });
const emit = defineEmits(['change']);
function move(i, d) {
    const j = i + d;
    if (j < 0 || j >= props.items.length) return;
    const c = [...props.items];
    [c[i], c[j]] = [c[j], c[i]];
    emit('change', c);
}
const update = (i, next) => emit('change', props.items.map((x, k) => (k === i ? next : x)));
</script>

<template>
    <div class="space-y-3">
        <div v-for="(it, i) in items" :key="i" class="space-y-3 rounded-lg border bg-muted/30 p-3">
            <div class="flex items-center gap-1">
                <span class="mr-auto text-[11px] font-semibold text-muted-foreground uppercase">#{{ i + 1 }}</span>
                <Button variant="ghost" size="icon-xs" aria-label="Move up" :disabled="i === 0" @click="move(i, -1)"><ArrowUp /></Button>
                <Button variant="ghost" size="icon-xs" aria-label="Move down" :disabled="i === items.length - 1" @click="move(i, 1)"><ArrowDown /></Button>
                <Button variant="ghost" size="icon-xs" aria-label="Remove" class="hover:text-danger" @click="emit('change', items.filter((_, k) => k !== i))"><Trash2 /></Button>
            </div>
            <slot :item="it" :update="(next) => update(i, next)" />
        </div>
        <Button size="xs" variant="outline" @click="emit('change', [...items, make()])"><Plus /> Add</Button>
    </div>
</template>
