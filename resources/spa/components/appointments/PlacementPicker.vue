<script setup>
import { computed, ref } from 'vue';

/**
 * Body placement (quote.front_back_view): the same body-area keys as the Blade body map, several
 * allowed, stored as "front-forearm-right,back-neck". options: [{ value, label }].
 */
const model = defineModel({ type: String, default: '' });
const props = defineProps({ options: { type: Array, default: () => [] }, invalid: Boolean, id: { type: String, default: undefined } });

const side = ref('front');
const selected = computed(() => (model.value || '').split(',').map((s) => s.trim()).filter(Boolean));
const known = computed(() => new Set(props.options.map((o) => o.value)));
/** Free text saved by older forms (not one of the keys) is shown and kept until replaced. */
const legacy = computed(() => selected.value.filter((v) => !known.value.has(v)));
const shown = computed(() => props.options.filter((o) => o.value.startsWith(`${side.value}-`)));
const labelOf = (v) => props.options.find((o) => o.value === v)?.label ?? v;
const count = (s) => selected.value.filter((v) => v.startsWith(`${s}-`)).length;

function toggle(v) {
    const set = new Set(selected.value.filter((x) => known.value.has(x)));
    set.has(v) ? set.delete(v) : set.add(v);
    model.value = [...set].join(',');
}
</script>

<template>
    <div :id="id" :aria-invalid="invalid || undefined" :class="['rounded-xl border bg-muted/20 p-3', invalid && 'border-danger']">
        <div class="mb-3 flex items-center gap-2">
            <div role="tablist" class="flex rounded-lg border bg-muted/60 p-0.5">
                <button
                    v-for="s in ['front', 'back']"
                    :key="s"
                    type="button"
                    role="tab"
                    :aria-selected="side === s"
                    :class="['inline-flex h-7 items-center gap-1.5 rounded-md px-3 text-[13px] font-medium capitalize text-muted-foreground transition-all', side === s && 'bg-card text-foreground shadow-sm']"
                    @click="side = s"
                >
                    {{ s }}
                    <span v-if="count(s)" class="tabular rounded bg-primary-soft px-1 text-[11px] text-primary">{{ count(s) }}</span>
                </button>
            </div>
            <span class="ml-auto text-xs text-muted-foreground">Tap every area the tattoo covers</span>
        </div>
        <div class="flex flex-wrap gap-1.5">
            <button
                v-for="o in shown"
                :key="o.value"
                type="button"
                :aria-pressed="selected.includes(o.value)"
                :class="[
                    'rounded-full border px-2.5 py-1 text-xs font-medium transition-colors',
                    selected.includes(o.value) ? 'border-primary bg-primary text-primary-foreground' : 'bg-card hover:border-primary/50 hover:bg-primary-soft/40',
                ]"
                @click="toggle(o.value)"
            >
                {{ o.label.replace(/^(Front|Back)\s+/, '') }}
            </button>
        </div>
        <p class="mt-3 text-[13px]">
            <template v-if="selected.length">
                <span class="text-muted-foreground">Selected: </span>
                <span class="font-medium">{{ selected.map(labelOf).join(', ') }}</span>
                <span v-if="legacy.length" class="block text-xs text-muted-foreground">Tap an area to replace the saved text placement.</span>
            </template>
            <span v-else class="text-muted-foreground">Nothing selected yet</span>
        </p>
    </div>
</template>
