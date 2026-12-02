<script setup>
import { computed } from 'vue';
import { Plus, Trash2 } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

const props = defineProps({ rows: { type: Array, default: () => [] } });
const emit = defineEmits(['change']);
const cols = computed(() => Math.max(1, ...props.rows.map((r) => r.length)));
const cellOf = (r, j) => r[j] ?? { h: false, html: '' };
function setCell(i, j, value) {
    emit(
        'change',
        props.rows.map((row, a) => (a === i ? Array.from({ length: cols.value }, (_, b) => (b === j ? { ...cellOf(row, j), html: value } : cellOf(row, b))) : row)),
    );
}
</script>

<template>
    <div class="space-y-2">
        <div class="overflow-x-auto">
            <table class="w-full border-separate border-spacing-1">
                <tbody>
                    <tr v-for="(r, i) in rows" :key="i">
                        <td v-for="j in cols" :key="j">
                            <input
                                :value="cellOf(r, j - 1).html.replace(/<[^>]+>/g, '')"
                                maxlength="255"
                                :class="`h-7 w-full min-w-20 rounded border bg-card px-1.5 text-xs ${cellOf(r, j - 1).h ? 'font-semibold' : ''}`"
                                :aria-label="`Row ${i + 1} cell ${j}`"
                                @input="setCell(i, j - 1, $event.target.value)"
                            />
                        </td>
                        <td><Button variant="ghost" size="icon-xs" aria-label="Remove row" @click="emit('change', rows.filter((_, a) => a !== i))"><Trash2 /></Button></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap gap-1.5">
            <Button size="xs" variant="outline" @click="emit('change', [...rows, Array.from({ length: cols }, () => ({ h: false, html: '' }))])"><Plus /> Row</Button>
            <Button size="xs" variant="outline" @click="emit('change', rows.map((r, i) => [...r, { h: i === 0 && r[0]?.h === true, html: '' }]))"><Plus /> Column</Button>
            <Button v-if="cols > 1" size="xs" variant="ghost" @click="emit('change', rows.map((r) => r.slice(0, cols - 1)))">Remove last column</Button>
            <Button size="xs" variant="ghost" @click="emit('change', rows.map((r, i) => (i === 0 ? r.map((c) => ({ ...c, h: !c.h })) : r)))">Toggle header row</Button>
        </div>
    </div>
</template>
