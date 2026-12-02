<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { ChartColumn, Table2 } from 'lucide-vue-next';
import { money, moneyCompact } from '@/lib/utils';
import CardHeader from '../ui/CardHeader.vue';
import Skeleton from '../ui/Skeleton.vue';

/**
 * Six-month trend card (port of tattoome-next charts/trend-chart.tsx): area for money over time,
 * grouped bars for counts, legend, hover tooltip and a table view for accessibility.
 * `data` rows look like { month: "Jun", revenue: 120 }; `series` like [{ key, label, color: '--chart-1' }].
 */
const props = defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
    data: { type: Array, default: null },
    series: { type: Array, required: true },
    kind: { type: String, default: 'area' },
    valueFormat: { type: String, default: 'number' },
    loading: Boolean,
});

const view = ref('chart');
const hover = ref(null);
const fmt = (v) => (props.valueFormat === 'money' ? money(v) : Number(v).toLocaleString());
const fmtAxis = (v) => (props.valueFormat === 'money' ? moneyCompact(v) : Number(v).toLocaleString());

// Plot geometry in pixels: the SVG is redrawn at the box's real width, so text never stretches.
const box = ref(null);
const W = ref(600);
const H = 224;
const PAD = { top: 10, right: 6, bottom: 26, left: 52 };
const plotW = computed(() => W.value - PAD.left - PAD.right);
const plotH = H - PAD.top - PAD.bottom;
let observer = null;
onMounted(() => {
    observer = new ResizeObserver(([e]) => (W.value = Math.max(240, e.contentRect.width)));
    if (box.value) observer.observe(box.value);
});
onBeforeUnmount(() => observer?.disconnect());
const watchBox = (el) => {
    if (el && observer && el !== box.value) observer.observe(el);
    box.value = el;
};

/** Rounded max and four evenly spaced ticks. */
const scale = computed(() => {
    const max = Math.max(0, ...(props.data ?? []).flatMap((r) => props.series.map((s) => Number(r[s.key] ?? 0))));
    if (max <= 0) return { max: 4, ticks: [0, 1, 2, 3, 4] };
    const raw = max / 4;
    const mag = 10 ** Math.floor(Math.log10(raw));
    const step = [1, 2, 2.5, 5, 10].map((m) => m * mag).find((s) => s >= raw) ?? raw;
    const nice = props.valueFormat === 'money' ? step : Math.max(1, Math.ceil(step));
    return { max: nice * 4, ticks: [0, 1, 2, 3, 4].map((i) => i * nice) };
});

const n = computed(() => props.data?.length ?? 0);
const band = computed(() => plotW.value / Math.max(1, n.value));
// Area charts run edge to edge (first month on the left axis, last on the right), bars sit in bands.
const xCenter = (i) =>
    props.kind === 'area' && n.value > 1 ? PAD.left + (plotW.value * i) / (n.value - 1) : PAD.left + band.value * i + band.value / 2;
const y = (v) => PAD.top + plotH - (Number(v) / scale.value.max) * plotH;

/** Monotone cubic curve through the points (recharts' type="monotone"): smooth, never overshoots. */
function linePath(key) {
    const pts = (props.data ?? []).map((r, i) => [xCenter(i), y(r[key] ?? 0)]);
    if (pts.length < 3) return pts.map(([px, py], i) => `${i ? 'L' : 'M'}${px.toFixed(1)},${py.toFixed(1)}`).join(' ');
    const d = pts.slice(0, -1).map((p, i) => (pts[i + 1][1] - p[1]) / (pts[i + 1][0] - p[0]));
    const m = pts.map((_, i) => (i === 0 ? d[0] : i === pts.length - 1 ? d[i - 1] : d[i - 1] * d[i] <= 0 ? 0 : (d[i - 1] + d[i]) / 2));
    for (let i = 0; i < d.length; i++) {
        if (d[i] === 0) {
            m[i] = m[i + 1] = 0;
            continue;
        }
        const a = m[i] / d[i];
        const b = m[i + 1] / d[i];
        const h = a * a + b * b;
        if (h > 9) {
            const t = 3 / Math.sqrt(h);
            m[i] = t * a * d[i];
            m[i + 1] = t * b * d[i];
        }
    }
    let path = `M${pts[0][0].toFixed(1)},${pts[0][1].toFixed(1)}`;
    for (let i = 0; i < pts.length - 1; i++) {
        const [x0, y0] = pts[i];
        const [x1, y1] = pts[i + 1];
        const dx = (x1 - x0) / 3;
        path += ` C${(x0 + dx).toFixed(1)},${(y0 + m[i] * dx).toFixed(1)} ${(x1 - dx).toFixed(1)},${(y1 - m[i + 1] * dx).toFixed(1)} ${x1.toFixed(1)},${y1.toFixed(1)}`;
    }
    return path;
}
function areaPath(key) {
    if (!n.value) return '';
    const base = PAD.top + plotH;
    return `${linePath(key)} L${xCenter(n.value - 1).toFixed(1)},${base} L${xCenter(0).toFixed(1)},${base} Z`;
}

const barW = computed(() => Math.min(22, (band.value * 0.72) / props.series.length - 2));
const barX = (i, si) => xCenter(i) - (barW.value * props.series.length + 2 * (props.series.length - 1)) / 2 + si * (barW.value + 2);

/** "2026-07" → "Jul" (axis) / "July 2026" (table, tooltip); other labels pass through. */
const isYm = (m) => /^\d{4}-\d{2}$/.test(String(m));
const ymDate = (m) => new Date(Number(String(m).slice(0, 4)), Number(String(m).slice(5, 7)) - 1, 1);
const monthShort = (m) => (isYm(m) ? ymDate(m).toLocaleString('en-US', { month: 'short' }) : m);
const monthLong = (m) => (isYm(m) ? ymDate(m).toLocaleString('en-US', { month: 'long', year: 'numeric' }) : m);

const total = (key) => (props.data ?? []).reduce((a, r) => a + Number(r[key] ?? 0), 0);
const headline = computed(() => {
    const sum = total(props.series[0].key) + (props.kind === 'bar' && props.series.length > 1 && props.series[1].key !== 'cancelled' ? total(props.series[1].key) : 0);
    return fmt(sum);
});
</script>

<template>
    <div class="card flex flex-col">
        <CardHeader :title="title" :description="description">
            <template #actions>
                <div class="flex rounded-md border p-0.5" role="group" aria-label="View">
                    <button
                        v-for="[v, Icon, label] in [['chart', ChartColumn, 'Chart'], ['table', Table2, 'Table']]"
                        :key="v"
                        type="button"
                        :aria-pressed="view === v"
                        :aria-label="`${label} view`"
                        :class="['grid size-6 place-items-center rounded text-muted-foreground transition-colors', view === v && 'bg-muted text-foreground']"
                        @click="view = v"
                    >
                        <component :is="Icon" class="size-3.5" />
                    </button>
                </div>
            </template>
        </CardHeader>

        <div class="flex-1 px-5 pb-4 pt-4">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
                <p v-if="data" class="tabular text-xl font-semibold">
                    {{ headline }} <span class="text-[13px] font-normal text-muted-foreground">in 6 months</span>
                </p>
                <ul v-if="series.length > 1" class="flex items-center gap-4 text-xs text-muted-foreground">
                    <li v-for="s in series" :key="s.key" class="flex items-center gap-1.5">
                        <span class="size-2.5 rounded-sm" :style="{ background: `var(${s.color})` }" />
                        {{ s.label }}
                    </li>
                </ul>
            </div>

            <Skeleton v-if="loading || !data" class="h-56 w-full" />

            <div v-else-if="view === 'table'" class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead class="text-left text-xs text-muted-foreground">
                        <tr class="border-b">
                            <th class="py-2 font-medium">Month</th>
                            <th v-for="s in series" :key="s.key" class="py-2 text-right font-medium">{{ s.label }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="row in data" :key="row.month">
                            <td class="py-2">{{ monthLong(row.month) }}</td>
                            <td v-for="s in series" :key="s.key" class="tabular py-2 text-right">{{ fmt(row[s.key] ?? 0) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else :ref="watchBox" class="relative h-56 animate-fade-in" @mouseleave="hover = null">
                <svg :viewBox="`0 0 ${W} ${H}`" :width="W" :height="H" class="overflow-visible" role="img" :aria-label="`${title} chart`">
                    <defs>
                        <linearGradient v-for="s in series" :id="`fill-${title}-${s.key}`.replace(/\W/g, '')" :key="s.key" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" :stop-color="`var(${s.color})`" stop-opacity="0.22" />
                            <stop offset="100%" :stop-color="`var(${s.color})`" stop-opacity="0" />
                        </linearGradient>
                    </defs>

                    <!-- grid + y axis -->
                    <g v-for="t in scale.ticks" :key="t">
                        <line :x1="PAD.left" :x2="W - PAD.right" :y1="y(t)" :y2="y(t)" stroke="var(--chart-grid)" />
                        <text :x="PAD.left - 8" :y="y(t)" text-anchor="end" dominant-baseline="middle" class="fill-muted-foreground text-[12px]">{{ fmtAxis(t) }}</text>
                    </g>
                    <!-- x axis -->
                    <text v-for="(r, i) in data" :key="r.month" :x="xCenter(i)" :y="H - 6" text-anchor="middle" class="fill-muted-foreground text-[12px]">{{ monthShort(r.month) }}</text>

                    <!-- hover band -->
                    <rect
                        v-if="hover !== null && kind === 'bar'"
                        :x="xCenter(hover) - band / 2 + 4"
                        :y="PAD.top"
                        :width="band - 8"
                        :height="plotH"
                        rx="6"
                        fill="var(--muted)"
                        opacity="0.6"
                    />
                    <line
                        v-if="hover !== null && kind === 'area'"
                        :x1="xCenter(hover)"
                        :x2="xCenter(hover)"
                        :y1="PAD.top"
                        :y2="PAD.top + plotH"
                        stroke="var(--muted-foreground)"
                        stroke-dasharray="3 3"
                       
                    />

                    <template v-if="kind === 'area'">
                        <g v-for="s in series" :key="s.key">
                            <path :d="areaPath(s.key)" :fill="`url(#${`fill-${title}-${s.key}`.replace(/\W/g, '')})`" />
                            <path :d="linePath(s.key)" fill="none" :stroke="`var(${s.color})`" stroke-width="2" stroke-linejoin="round" />
                        </g>
                    </template>
                    <template v-else>
                        <g v-for="(r, i) in data" :key="r.month">
                            <rect
                                v-for="(s, si) in series"
                                :key="s.key"
                                :x="barX(i, si)"
                                :y="y(r[s.key] ?? 0)"
                                :width="barW"
                                :height="Math.max(0, PAD.top + plotH - y(r[s.key] ?? 0))"
                                rx="3"
                                :fill="`var(${s.color})`"
                            />
                        </g>
                    </template>

                    <template v-if="hover !== null && kind === 'area'">
                        <circle v-for="s in series" :key="`dot-${s.key}`" :cx="xCenter(hover)" :cy="y(data[hover][s.key] ?? 0)" r="4" :fill="`var(${s.color})`" stroke="var(--card)" stroke-width="2" />
                    </template>

                    <!-- hit areas -->
                    <rect
                        v-for="(r, i) in data"
                        :key="`hit-${r.month}`"
                        :x="Math.max(PAD.left, xCenter(i) - band / 2)"
                        :y="PAD.top"
                        :width="band"
                        :height="plotH"
                        fill="transparent"
                        @mouseenter="hover = i"
                    />
                </svg>


                <div
                    v-if="hover !== null"
                    class="pointer-events-none absolute top-2 z-10 min-w-40 rounded-lg border bg-popover px-3 py-2 text-[13px] shadow-[var(--shadow-pop)]"
                    :style="xCenter(hover) / W > 0.6 ? { right: `${(1 - xCenter(hover) / W) * 100 + 3}%` } : { left: `${(xCenter(hover) / W) * 100 + 3}%` }"
                >
                    <p class="mb-1.5 text-xs font-medium text-muted-foreground">{{ monthLong(data[hover].month) }}</p>
                    <p v-for="s in series" :key="s.key" class="flex items-center justify-between gap-4">
                        <span class="flex items-center gap-1.5 text-muted-foreground">
                            <span class="size-2 rounded-sm" :style="{ background: `var(${s.color})` }" />{{ s.label }}
                        </span>
                        <span class="tabular font-medium text-foreground">{{ fmt(data[hover][s.key] ?? 0) }}</span>
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
