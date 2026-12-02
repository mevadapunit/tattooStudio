<script setup>
import { ref } from 'vue';
import { ArrowDown, ArrowUp, ChevronRight, Copy, Plus, Trash2 } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { BLOCK_LABEL, blockLabel, blockSummary, childAddr, isContainer } from '@/lib/site/editor-model';
import AddBlock from './AddBlock.vue';

defineOptions({ name: 'OutlineList' });
/** One level of the outline (recursive). `actions`: { select, move, duplicate, remove, add, library }. */
const props = defineProps({ list: { type: Array, required: true }, parent: { type: String, default: '' }, depth: { type: Number, default: 0 }, selected: { type: String, default: null }, hovered: { type: String, default: null }, actions: { type: Object, required: true } });
const openMap = ref({});
const addrOf = (i) => childAddr(props.parent, i);
const hasKids = (b) => isContainer(b) || b.t === 'faq';
const expanded = (b, addr) => openMap.value[addr] ?? ((!!props.selected && props.selected.startsWith(`${addr}.`)) || props.depth > 0);
const iconBtn = 'grid size-6 place-items-center rounded text-muted-foreground hover:bg-background hover:text-foreground disabled:opacity-30 [&_svg]:size-3.5';
</script>

<template>
    <ul>
        <template v-for="(b, i) in list" :key="i">
            <li v-if="depth === 0 && i > 0" class="relative h-1.5" role="presentation">
                <button
                    type="button"
                    class="group/ins absolute inset-x-2 top-1/2 z-10 flex h-5 -translate-y-1/2 items-center gap-2 rounded opacity-0 transition-opacity hover:opacity-100 focus-visible:opacity-100 focus-visible:outline-none"
                    @click="actions.library(i)"
                >
                    <span aria-hidden="true" class="h-px flex-1 bg-primary/60" />
                    <span class="inline-flex items-center gap-1 rounded-full bg-primary px-2 py-0.5 text-[11px] font-medium text-primary-foreground shadow-sm"><Plus class="size-3" /> Add section here</span>
                    <span aria-hidden="true" class="h-px flex-1 bg-primary/60" />
                </button>
            </li>
            <li v-if="b && b.t">
                <div
                    :class="cn('group relative flex h-8 items-center gap-1 pr-1.5 text-[13px]', selected === addrOf(i) ? 'bg-primary/12 text-foreground' : hovered === addrOf(i) ? 'bg-muted/80' : 'hover:bg-muted/60')"
                    :style="{ paddingLeft: `${8 + depth * 14}px` }"
                >
                    <span v-if="selected === addrOf(i)" aria-hidden="true" class="absolute inset-y-0 left-0 w-0.5 bg-primary" />
                    <button
                        v-if="hasKids(b)"
                        type="button"
                        :aria-label="expanded(b, addrOf(i)) ? 'Collapse' : 'Expand'"
                        class="grid size-5 shrink-0 place-items-center rounded text-muted-foreground hover:bg-muted"
                        @click="openMap[addrOf(i)] = !expanded(b, addrOf(i))"
                    >
                        <ChevronRight :class="cn('size-3.5 transition-transform', expanded(b, addrOf(i)) && 'rotate-90')" />
                    </button>
                    <span v-else class="size-5 shrink-0" />
                    <button type="button" class="flex min-w-0 flex-1 items-baseline gap-2 text-left" :title="blockSummary(b)" @click="actions.select(addrOf(i))">
                        <span :class="cn('shrink-0 font-medium', isContainer(b) && 'text-muted-foreground')">{{ blockLabel(b) }}</span>
                        <span v-if="b.hide" class="shrink-0 rounded bg-muted px-1 text-[10px] text-muted-foreground">{{ b.hide === 'mobile' ? 'no phones' : 'phones only' }}</span>
                        <span class="truncate text-[12px] text-muted-foreground">{{ blockSummary(b) }}</span>
                    </button>
                    <div :class="cn('flex shrink-0 items-center opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100', selected === addrOf(i) && 'opacity-100')">
                        <button type="button" aria-label="Move up" title="Move up" :disabled="i === 0" :class="iconBtn" @click="actions.move(addrOf(i), -1)"><ArrowUp /></button>
                        <button type="button" aria-label="Move down" title="Move down" :disabled="i === list.length - 1" :class="iconBtn" @click="actions.move(addrOf(i), 1)"><ArrowDown /></button>
                        <button type="button" aria-label="Duplicate" title="Duplicate" :class="iconBtn" @click="actions.duplicate(addrOf(i))"><Copy /></button>
                        <button type="button" aria-label="Delete" title="Delete" :class="cn(iconBtn, 'hover:text-danger')" @click="actions.remove(addrOf(i))"><Trash2 /></button>
                    </div>
                </div>
                <div v-if="hasKids(b) && expanded(b, addrOf(i))">
                    <template v-if="b.t === 'faq'">
                        <div v-for="(it, k) in b.items ?? []" :key="k">
                            <p class="truncate py-1 text-[12px] font-medium text-muted-foreground" :style="{ paddingLeft: `${8 + (depth + 1) * 14 + 24}px` }">Q{{ k + 1 }}: {{ it.q }}</p>
                            <OutlineList :list="it.c ?? []" :parent="`${addrOf(i)}.${k}`" :depth="depth + 2" :selected="selected" :hovered="hovered" :actions="actions" />
                            <div class="py-1" :style="{ paddingLeft: `${8 + (depth + 2) * 14 + 24}px` }">
                                <AddBlock compact label="Add to answer" @add="actions.add(`${addrOf(i)}.${k}`, (it.c ?? []).length, $event)" />
                            </div>
                        </div>
                    </template>
                    <template v-else>
                        <OutlineList :list="b.c ?? []" :parent="addrOf(i)" :depth="depth + 1" :selected="selected" :hovered="hovered" :actions="actions" />
                        <div class="py-1" :style="{ paddingLeft: `${8 + (depth + 1) * 14 + 24}px` }">
                            <AddBlock
                                compact
                                :label="b.t === 'row' ? 'Add column' : `Add to ${BLOCK_LABEL[b.t].toLowerCase()}`"
                                :only="b.t === 'row' ? ['col'] : null"
                                @add="actions.add(addrOf(i), (b.c ?? []).length, $event)"
                            />
                        </div>
                    </template>
                </div>
            </li>
        </template>
    </ul>
</template>
