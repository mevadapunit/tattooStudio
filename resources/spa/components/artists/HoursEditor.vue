<script setup>
import { computed } from 'vue';
import { Copy, Moon } from 'lucide-vue-next';
import { CLOCK_OPTIONS, DAYS, fmtClock } from '@/lib/artists/options';
import Button from '@/components/ui/Button.vue';
import Select from '@/components/ui/Select.vue';
import Switch from '@/components/ui/Switch.vue';

/** Weekly business hours: v-model { sunday: { from, to, closed }, … } with "copy to open days". */
const model = defineModel({ type: Object, required: true });
defineProps({ errors: { type: Object, default: () => ({}) }, disabled: Boolean });
/** 15-minute times, plus a saved off-grid time so it still shows. */
const clockOptions = (cur) => (!cur || CLOCK_OPTIONS.some((o) => o.value === cur) ? CLOCK_OPTIONS : [{ value: cur, label: fmtClock(cur) }, ...CLOCK_OPTIONS]);

const set = (day, patch) => (model.value = { ...model.value, [day]: { ...model.value[day], ...patch } });
function copyFrom(day) {
    const src = model.value[day];
    const next = { ...model.value };
    for (const d of DAYS) if (!next[d.key].closed || d.key === day) next[d.key] = { ...next[d.key], from: src.from, to: src.to };
    model.value = next;
}
const openDays = computed(() => DAYS.filter((d) => !model.value[d.key].closed).length);
</script>

<template>
    <div class="space-y-3">
        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Open days">
            <button
                v-for="d in DAYS"
                :key="d.key"
                type="button"
                :aria-pressed="!model[d.key].closed"
                :class="[
                    'h-9 w-12 rounded-lg border text-[13px] font-semibold transition-all active:scale-95',
                    !model[d.key].closed ? 'border-primary bg-primary text-primary-foreground shadow-xs' : 'bg-card text-muted-foreground hover:border-foreground/25',
                ]"
                @click="set(d.key, { closed: !model[d.key].closed })"
            >
                {{ d.short }}
            </button>
            <span class="ml-auto self-center text-xs text-muted-foreground">Open {{ openDays }} day{{ openDays === 1 ? '' : 's' }} a week</span>
        </div>
        <ul class="divide-y rounded-xl border">
            <li v-for="d in DAYS" :key="d.key" :class="['flex flex-col gap-2 px-3.5 py-2.5 sm:flex-row sm:items-center', model[d.key].closed && 'bg-muted/30']">
                <div class="flex min-w-36 items-center gap-3">
                    <Switch :model-value="!model[d.key].closed" :aria-label="`${d.label} open`" @update:model-value="(v) => set(d.key, { closed: !v })" />
                    <span :class="['text-sm font-medium', model[d.key].closed && 'text-muted-foreground']">{{ d.label }}</span>
                </div>
                <span v-if="model[d.key].closed" class="inline-flex items-center gap-1.5 text-[13px] text-muted-foreground sm:ml-2"><Moon class="size-3.5" /> Closed</span>
                <div v-else class="flex flex-1 flex-wrap items-center gap-2">
                    <div class="w-36"><Select :model-value="model[d.key].from" :options="clockOptions(model[d.key].from)" :aria-label="`${d.label} opens`" :disabled="disabled" :invalid="Boolean(errors[d.key])" @update:model-value="(v) => set(d.key, { from: v })" /></div>
                    <span class="text-xs text-muted-foreground">to</span>
                    <div class="w-36"><Select :model-value="model[d.key].to" :options="clockOptions(model[d.key].to)" :aria-label="`${d.label} closes`" :disabled="disabled" :invalid="Boolean(errors[d.key])" @update:model-value="(v) => set(d.key, { to: v })" /></div>
                    <Button variant="ghost" size="xs" class="ml-auto" :disabled="disabled" @click="copyFrom(d.key)"><Copy /> Copy to open days</Button>
                    <p v-if="errors[d.key]" class="w-full text-[13px] font-medium text-danger">{{ errors[d.key] }}</p>
                </div>
            </li>
        </ul>
    </div>
</template>
