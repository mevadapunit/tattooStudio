<script setup>
import { Plus } from 'lucide-vue-next';
import { confirmAction } from '@/lib/confirm';
import Button from '@/components/ui/Button.vue';
import RowTools from './RowTools.vue';
import { moveItem } from './chrome-edit';

/** A simple ordered list of cards: move up / down, remove (asks first), add. Slot: { item, set(patch) }. */
const props = defineProps({ items: { type: Array, required: true }, make: { type: Function, required: true }, max: { type: Number, default: 30 }, addLabel: { type: String, required: true }, noun: { type: String, required: true } });
const emit = defineEmits(['change']);
async function remove(it) {
    if (await confirmAction({ title: `Remove this ${props.noun}?`, description: 'It disappears from the website when you save.', confirmLabel: 'Remove', tone: 'danger' })) emit('change', props.items.filter((x) => x.id !== it.id));
}
const set = (it, p) => emit('change', props.items.map((x) => (x.id === it.id ? { ...x, ...p } : x)));
</script>

<template>
    <div class="space-y-2">
        <div v-for="(it, i) in items" :key="it.id" class="rounded-lg border bg-background/60 p-2.5">
            <div class="mb-2 flex items-center justify-between">
                <span class="text-[11px] font-semibold text-muted-foreground">{{ noun[0].toUpperCase() + noun.slice(1) }} {{ i + 1 }}</span>
                <RowTools :first="i === 0" :last="i === items.length - 1" @up="emit('change', moveItem(items, i, -1))" @down="emit('change', moveItem(items, i, 1))" @remove="remove(it)" />
            </div>
            <slot :item="it" :set="(p) => set(it, p)" />
        </div>
        <Button variant="outline" size="sm" :disabled="items.length >= max" @click="emit('change', [...items, make()])"><Plus /> {{ addLabel }}</Button>
    </div>
</template>
