<script setup>
import { CornerDownRight, CornerLeftUp, Plus } from 'lucide-vue-next';
import { confirmAction } from '@/lib/confirm';
import Button from '@/components/ui/Button.vue';
import Tooltip from '@/components/ui/Tooltip.vue';
import ChromeLinkFields from './ChromeLinkFields.vue';
import RowTools from './RowTools.vue';
import { moveItem, newId } from './chrome-edit';

/** Menu items with one level of dropdown items (like WordPress' Menus screen). */
const props = defineProps({ items: { type: Array, required: true } });
const emit = defineEmits(['change']);
const change = (v) => emit('change', v);
const setItem = (i, p) => change(props.items.map((x, j) => (j === i ? { ...x, ...p } : x)));
async function remove(i) {
    const it = props.items[i];
    const kids = it.children.length;
    if (
        !(await confirmAction({
            title: `Remove “${it.label || 'this item'}” from the menu?`,
            description: kids ? `Its ${kids} dropdown item${kids === 1 ? '' : 's'} are removed too. Changes reach the website when you save.` : 'It disappears from the website when you save.',
            confirmLabel: 'Remove',
            tone: 'danger',
        }))
    )
        return;
    change(props.items.filter((_, j) => j !== i));
}
function indent(i) {
    const it = props.items[i];
    const prev = props.items[i - 1];
    if (!prev || it.children.length) return;
    const sub = { id: it.id, label: it.label, href: it.href, newTab: it.newTab };
    change(props.items.flatMap((x, j) => (j === i ? [] : j === i - 1 ? [{ ...prev, children: [...prev.children, sub] }] : [x])));
}
function outdent(i, k) {
    const parent = props.items[i];
    const sub = parent.children[k];
    const next = props.items.slice();
    next[i] = { ...parent, children: parent.children.filter((_, j) => j !== k) };
    next.splice(i + 1, 0, { ...sub, children: [] });
    change(next);
}
async function removeChild(i, c) {
    const it = props.items[i];
    if (await confirmAction({ title: `Remove “${c.label || 'this item'}” from the dropdown?`, description: 'It disappears from the website when you save.', confirmLabel: 'Remove', tone: 'danger' }))
        setItem(i, { children: it.children.filter((x) => x.id !== c.id) });
}
</script>

<template>
    <div class="space-y-2">
        <div v-for="(it, i) in items" :key="it.id" class="rounded-lg border bg-background/60">
            <div class="flex items-center justify-between gap-2 border-b px-2.5 py-1.5">
                <span class="truncate text-[12px] font-semibold">{{ it.label || 'New item' }}</span>
                <RowTools :first="i === 0" :last="i === items.length - 1" @up="change(moveItem(items, i, -1))" @down="change(moveItem(items, i, 1))" @remove="remove(i)">
                    <Tooltip content="Move into the dropdown of the item above">
                        <Button size="icon-xs" variant="ghost" aria-label="Make it a dropdown item" :disabled="i === 0 || it.children.length > 0" @click="indent(i)"><CornerDownRight /></Button>
                    </Tooltip>
                </RowTools>
            </div>
            <div class="space-y-2 p-2.5">
                <ChromeLinkFields :item="it" @set="setItem(i, $event)" />
                <div v-if="it.children.length" class="space-y-2 border-l-2 border-primary/30 pl-3">
                    <p class="text-[11px] font-semibold text-muted-foreground">Dropdown</p>
                    <div v-for="(c, k) in it.children" :key="c.id" class="rounded-md border bg-card p-2">
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="truncate text-[11.5px] font-medium">{{ c.label || 'New item' }}</span>
                            <RowTools
                                :first="k === 0"
                                :last="k === it.children.length - 1"
                                @up="setItem(i, { children: moveItem(it.children, k, -1) })"
                                @down="setItem(i, { children: moveItem(it.children, k, 1) })"
                                @remove="removeChild(i, c)"
                            >
                                <Tooltip content="Move out of the dropdown"><Button size="icon-xs" variant="ghost" aria-label="Move out of the dropdown" @click="outdent(i, k)"><CornerLeftUp /></Button></Tooltip>
                            </RowTools>
                        </div>
                        <ChromeLinkFields :item="c" @set="(p) => setItem(i, { children: it.children.map((x) => (x.id === c.id ? { ...x, ...p } : x)) })" />
                    </div>
                </div>
                <Button variant="ghost" size="xs" :disabled="it.children.length >= 30" @click="setItem(i, { children: [...it.children, { id: newId(), label: '', href: '', newTab: false }] })"><Plus /> Add dropdown item</Button>
            </div>
        </div>
        <Button variant="outline" size="sm" :disabled="items.length >= 30" @click="change([...items, { id: newId(), label: '', href: '', newTab: false, children: [] }])"><Plus /> Add menu item</Button>
    </div>
</template>
