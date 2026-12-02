<script setup>
import { computed, ref } from 'vue';
import { RotateCcw } from 'lucide-vue-next';
import Segmented from '@/components/data/Segmented.vue';
import { BACK_DECOR, BACK_ZONES, BODY_VIEWBOX, FRONT_DECOR, FRONT_ZONES } from '@/lib/customer/bodyMapPaths';
import { zoneName } from '@/lib/customer/constants';

/**
 * Body map: front/back figure, one zone selectable, or two on the torso (chest, stomach, hips,
 * shoulder blades, lower back), stored as a comma list. Tap again to remove. Front view: the
 * person's RIGHT is on the viewer's left. `mappings` (lookups → bodyPlacements) gives the display
 * names and placement titles and limits the clickable zones.
 */
const model = defineModel({ type: String, default: '' });
const props = defineProps({ readOnly: Boolean, mappings: { type: Array, default: () => [] } });

const TORSO = /^(?:front-(?:chest-left|chest-right|abdomen|hip-left|hip-right)|back-(?:shoulderblade|loin)-(?:left|right))$/;
const isTorso = (k) => TORSO.test(k);
const list = (v) => [...new Set(String(v ?? '').split(',').map((s) => s.trim()).filter(Boolean))];

const selected = computed(() => list(model.value));
const view = ref(model.value?.startsWith('back-') ? 'back' : 'front');
const hover = ref(null);
const full = ref(false);
const names = computed(() => new Map(props.mappings.filter((m) => m.value).map((m) => [m.value, m.name ?? ''])));
const mains = computed(() => new Map(props.mappings.filter((m) => m.value && m.placementTitle).map((m) => [m.value, m.placementTitle.trim()])));
const zones = computed(() => (view.value === 'front' ? FRONT_ZONES : BACK_ZONES));
const decor = computed(() => (view.value === 'front' ? FRONT_DECOR : BACK_DECOR));
const label = (k) => list(k).map((x) => names.value.get(x) || zoneName(x)).join(' + ');
const enabled = (k) => !props.mappings.length || names.value.has(k);
const bothSides = computed(() => selected.value.some((k) => k.startsWith('front-')) && selected.value.some((k) => k.startsWith('back-')));
const placements = computed(() => [...new Set((hover.value ? [hover.value] : selected.value).map((k) => mains.value.get(k)).filter(Boolean))]);
const capsules = computed(() => (hover.value ? [label(hover.value)] : selected.value.map(label)));
const capsActive = computed(() => !hover.value || selected.value.includes(hover.value));

function pick(k) {
    if (props.readOnly || !enabled(k)) return;
    full.value = false;
    if (selected.value.includes(k)) return (model.value = selected.value.filter((s) => s !== k).join(','));
    // Anywhere outside the torso it's one area: the new pick replaces the old one.
    if (!isTorso(k) || !selected.value.every(isTorso)) return (model.value = k);
    if (selected.value.length >= 2) return (full.value = true);
    model.value = [...selected.value, k].join(',');
}
</script>

<template>
    <div class="flex flex-col items-center gap-3">
        <Segmented v-if="!readOnly || bothSides" v-model="view" label="Body side" :options="[{ value: 'front', label: 'Front' }, { value: 'back', label: 'Back' }]" />
        <div class="relative w-full max-w-[250px] rounded-2xl bg-muted/40 px-4 pb-3 pt-6">
            <span class="absolute left-3 top-2 text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">{{ view === 'front' ? 'R' : 'L' }}</span>
            <span class="absolute right-3 top-2 text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">{{ view === 'front' ? 'L' : 'R' }}</span>
            <svg :key="view" :viewBox="BODY_VIEWBOX" fill="none" class="w-full animate-fade-in select-none" role="group" :aria-label="`Body map, ${view} view`">
                <path
                    v-for="z in zones"
                    :key="z.key"
                    :d="z.d"
                    :role="enabled(z.key) && !readOnly ? 'button' : undefined"
                    :tabindex="enabled(z.key) && !readOnly ? 0 : undefined"
                    :aria-label="label(z.key)"
                    :aria-pressed="enabled(z.key) && !readOnly ? selected.includes(z.key) : undefined"
                    :class="[
                        'stroke-white/70 stroke-[0.6] outline-none transition-[fill] duration-150 dark:stroke-black/40',
                        selected.includes(z.key) ? 'fill-primary' : 'fill-[rgb(14,8,89)] dark:fill-[rgb(150,146,205)]',
                        enabled(z.key) && !readOnly && !selected.includes(z.key) && 'cursor-pointer hover:fill-[rgb(127,123,179)] focus-visible:fill-[rgb(127,123,179)]',
                        !enabled(z.key) && 'opacity-40',
                    ]"
                    @click="pick(z.key)"
                    @keydown.enter.prevent="pick(z.key)"
                    @keydown.space.prevent="pick(z.key)"
                    @mouseenter="enabled(z.key) && !readOnly && (hover = z.key)"
                    @mouseleave="hover = null"
                    @focus="enabled(z.key) && !readOnly && (hover = z.key)"
                    @blur="hover = null"
                />
                <path v-for="(d, i) in decor" :key="`d${i}`" :d="d.d" stroke="#CECECF" :stroke-width="d.width" :stroke-linecap="d.cap" class="pointer-events-none" />
            </svg>
        </div>
        <div class="flex min-h-7 w-full flex-col items-center gap-2" aria-live="polite">
            <span v-if="capsules.length" class="flex flex-wrap items-center justify-center gap-1.5">
                <template v-for="(c, i) in capsules" :key="c">
                    <span v-if="i > 0" aria-hidden="true" class="text-xs font-semibold text-muted-foreground">+</span>
                    <span :class="['rounded-full border px-3 py-1 text-[13px] font-medium leading-tight', capsActive ? 'border-primary/50 bg-primary-soft text-primary' : 'border-border bg-muted text-foreground']">{{ c }}</span>
                </template>
            </span>
            <p v-else class="text-center text-sm text-muted-foreground">{{ readOnly ? 'No placement selected' : 'Tap a body area' }}</p>
            <div v-if="placements.length" class="flex flex-wrap items-center justify-center gap-x-1.5 gap-y-1 text-xs text-muted-foreground">
                <span>Placement:</span>
                <span class="flex flex-wrap items-center justify-center gap-1.5">
                    <template v-for="(p, i) in placements" :key="p">
                        <span v-if="i > 0" aria-hidden="true" class="text-xs font-semibold text-muted-foreground">+</span>
                        <span :class="['rounded-full border px-2 py-0.5 text-xs font-medium leading-tight', capsActive ? 'border-primary/50 bg-primary-soft text-primary' : 'border-border bg-muted text-foreground']">{{ p }}</span>
                    </template>
                </span>
            </div>
        </div>
        <p v-if="!readOnly && full && selected.length >= 2" role="alert" class="text-center text-xs font-medium text-danger">You can pick up to 2 areas. Tap a selected one to remove it first.</p>
        <button v-if="!readOnly && model" type="button" class="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground hover:text-foreground" @click="model = ''">
            <RotateCcw class="size-3" /> Clear selection
        </button>
    </div>
</template>
