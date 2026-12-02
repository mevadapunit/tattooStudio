<script setup>
import { Check, Minus } from 'lucide-vue-next';
import Skeleton from '@/components/ui/Skeleton.vue';
import Spinner from '@/components/ui/Spinner.vue';
import Tooltip from '@/components/ui/Tooltip.vue';
import { perMonth } from './billing';

/**
 * Full feature comparison (plans × features, grouped by section).
 * Read-only by default; `editable` turns every cell into a toggle button (emits toggle(feature, planId, next))
 * and the `row-actions` slot ({ feature, section, index }) adds per-feature controls.
 */
defineProps({
    plans: { type: Array, default: () => [] },
    sections: { type: Array, default: () => [] },
    currentId: { type: Number, default: null },
    editable: Boolean,
    pending: { type: Object, default: () => new Set() },
    loading: Boolean,
    footnote: { type: String, default: null },
});
const emit = defineEmits(['toggle']);
</script>

<template>
    <div v-if="loading" class="card space-y-3 p-4">
        <div v-for="i in 8" :key="i" class="flex items-center gap-4" :style="{ opacity: 1 - i * 0.08 }">
            <Skeleton class="h-3 flex-1" />
            <Skeleton v-for="j in 4" :key="j" class="size-5 rounded-full" />
        </div>
    </div>
    <div v-else class="card overflow-hidden">
        <div class="scrollbar-pretty relative overflow-x-auto">
            <table class="w-full min-w-[640px] text-[13px]">
                <thead>
                    <tr class="border-b bg-muted/40">
                        <th scope="col" class="sticky left-0 z-10 bg-muted px-4 py-3 text-left text-xs font-medium text-muted-foreground">Features</th>
                        <th v-for="p in plans" :key="p.id" scope="col" :class="['px-3 py-3 text-center', p.id === currentId && 'bg-primary-soft/60']">
                            <p class="text-[13px] font-semibold">{{ p.name }}</p>
                            <p class="tabular text-xs font-normal text-muted-foreground">{{ p.price > 0 ? `${perMonth(p.price)}/mo` : 'Free' }}</p>
                        </th>
                        <th v-if="$slots['row-actions']" class="w-28 px-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <template v-for="s in sections" :key="s.section">
                        <tr class="border-b bg-muted/20">
                            <th :colspan="plans.length + 1 + ($slots['row-actions'] ? 1 : 0)" scope="colgroup" class="sticky left-0 px-4 pb-2 pt-4 text-left text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                                {{ s.section }}
                            </th>
                        </tr>
                        <tr v-for="(f, fi) in s.features" :key="f.id" :class="['group/row border-b last:border-0 hover:bg-row-hover', f.isActive === false && 'opacity-55']">
                            <th scope="row" class="sticky left-0 z-10 bg-card px-4 py-2.5 text-left font-normal group-hover/row:bg-muted/30">
                                <span class="font-medium text-foreground/90">{{ f.name }}</span>
                                <span v-if="f.note" class="ml-1.5 text-xs text-muted-foreground">({{ f.note }})</span>
                                <span v-if="f.isActive === false" class="ml-1.5 text-xs text-muted-foreground">· hidden</span>
                            </th>
                            <td v-for="p in plans" :key="p.id" :class="['px-3 py-2 text-center', p.id === currentId && 'bg-primary-soft/30']">
                                <Tooltip v-if="editable" :content="`${f.values[p.id] ? 'Disable' : 'Enable'} for ${p.name}`">
                                <button
                                    type="button"
                                    :disabled="pending.has(`${f.id}:${p.id}`)"
                                    :aria-pressed="Boolean(f.values[p.id])"
                                    :aria-label="`${f.name} — ${p.name}: ${f.values[p.id] ? 'included' : 'not included'}`"
                                    class="mx-auto grid size-8 place-items-center rounded-lg transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                                    @click="emit('toggle', f, p.id, !f.values[p.id])"
                                >
                                    <Spinner v-if="pending.has(`${f.id}:${p.id}`)" class="size-4 text-muted-foreground" />
                                    <span v-else-if="f.values[p.id]" class="grid size-5 place-items-center rounded-full bg-success-soft text-success"><Check class="size-3.5" :stroke-width="3" /></span>
                                    <Minus v-else class="size-4 text-muted-foreground/40" />
                                </button>
                                </Tooltip>
                                <span v-else class="inline-grid size-8 place-items-center" :aria-label="f.values[p.id] ? 'Included' : 'Not included'">
                                    <span v-if="f.values[p.id]" class="grid size-5 place-items-center rounded-full bg-success-soft text-success"><Check class="size-3.5" :stroke-width="3" /></span>
                                    <Minus v-else class="size-4 text-muted-foreground/40" />
                                </span>
                            </td>
                            <td v-if="$slots['row-actions']" class="px-3 py-1.5 text-right"><slot name="row-actions" :feature="f" :section="s" :index="fi" /></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <p v-if="footnote" class="border-t px-4 py-3 text-xs text-muted-foreground">{{ footnote }}</p>
    </div>
</template>
