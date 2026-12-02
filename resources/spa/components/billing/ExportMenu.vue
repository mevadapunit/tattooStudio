<script setup>
import { computed, ref, watch } from 'vue';
import { DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';
import { Download, FileSpreadsheet, FileText, FileType2, X } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { cn } from '@/lib/utils';
import Button from '@/components/ui/Button.vue';
import CheckboxBox from '@/components/ui/CheckboxBox.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/**
 * Export button + dialog (tattoome-next ExportMenu): choose format and columns, see a live preview,
 * download. The endpoint answers `format=preview` with { title, subtitle, filename, total, columns, rows, totals }
 * and `format=xlsx|csv|pdf&columns=a,b` with the file (App\Domain\Billing\Services\TableExport).
 * variants: preset subsets, e.g. [{ label: 'Tier 1', query: { tier: 1 } }].
 */
const props = defineProps({
    path: { type: String, required: true },
    query: { type: Object, default: () => ({}) },
    formats: { type: Array, default: () => ['xlsx', 'csv', 'pdf'] },
    variants: { type: Array, default: null },
    label: { type: String, default: 'Export' },
});

const FORMATS = {
    xlsx: { label: 'Excel', hint: '.xlsx with totals', icon: FileSpreadsheet },
    csv: { label: 'CSV', hint: 'Plain comma-separated', icon: FileType2 },
    pdf: { label: 'PDF', hint: 'Print-ready document', icon: FileText },
};
const COLS_KEY = `tm:export-cols:${props.path}`;
const letters = (i) => {
    let s = '';
    for (let n = i + 1; n > 0; n = Math.floor((n - 1) / 26)) s = String.fromCharCode(65 + ((n - 1) % 26)) + s;
    return s;
};

const open = ref(false);
const format = ref(props.formats[0]);
const variant = ref(0);
const selected = ref(null); // Set of keys
const downloading = ref(false);
const preview = ref(null);
const previewError = ref(null);
const pending = ref(false);

const fullQuery = computed(() => {
    const q = { ...props.query, ...(props.variants?.[variant.value]?.query ?? {}) };
    delete q.page;
    delete q.pageSize;
    return Object.fromEntries(Object.entries(q).filter(([, v]) => v !== undefined && v !== null && v !== '' && v !== 'all'));
});

async function loadPreview() {
    pending.value = true;
    previewError.value = null;
    try {
        preview.value = await api.get(props.path, { ...fullQuery.value, format: 'preview' });
        if (!selected.value) {
            const cols = preview.value.columns;
            let remembered = null;
            try {
                remembered = JSON.parse(localStorage.getItem(COLS_KEY) ?? 'null');
            } catch {}
            const valid = remembered?.filter((k) => cols.some((c) => c.key === k));
            selected.value = new Set(valid?.length ? valid : cols.map((c) => c.key));
        }
    } catch (e) {
        previewError.value = e;
    } finally {
        pending.value = false;
    }
}
watch(open, (v) => v && loadPreview());
watch(variant, () => open.value && loadPreview());

const cols = computed(() => preview.value?.columns ?? []);
const visible = computed(() => cols.value.filter((c) => selected.value?.has(c.key)));
function toggle(key) {
    const n = new Set(selected.value ?? []);
    n.has(key) ? n.delete(key) : n.add(key);
    selected.value = n;
}

/** First column without a total gets the "Total" label, like the server. */
const totals = computed(() => {
    const t = preview.value?.totals;
    if (!t) return null;
    const vals = visible.value.map((c) => (t[c.key] === '' || t[c.key] === 'Total' ? null : (t[c.key] ?? null)));
    if (vals.every((v) => v === null)) return null;
    const at = vals.findIndex((v) => v === null);
    return vals.map((v, i) => (i === at ? 'Total' : (v ?? '')));
});
const csvEsc = (v) => (/[",\n]/.test(v) ? `"${v.replace(/"/g, '""')}"` : v);
const csvRaw = (c, v) => (c.money ? String(v).replace(/[$,]/g, '') : String(v ?? ''));
const csvLines = computed(() => {
    if (!preview.value) return [];
    const lines = [visible.value.map((c) => csvEsc(c.header)), ...preview.value.rows.map((r) => visible.value.map((c) => csvEsc(csvRaw(c, r[c.key] ?? ''))))];
    if (totals.value) lines.push(totals.value.map((v, i) => csvEsc(csvRaw(visible.value[i], v))));
    return lines;
});
const CSV_TINTS = ['text-foreground', 'text-primary', 'text-[var(--chart-2)]', 'text-success', 'text-muted-foreground'];
const landscape = computed(() => visible.value.length > 6);
const totalWidth = computed(() => visible.value.reduce((a, c) => a + c.width, 0) || 1);
const today = new Date().toISOString().slice(0, 10);

async function download() {
    if (!visible.value.length) return;
    downloading.value = true;
    try {
        const keys = cols.value.filter((c) => selected.value.has(c.key)).map((c) => c.key);
        try {
            localStorage.setItem(COLS_KEY, JSON.stringify(keys));
        } catch {}
        const res = await fetch(api.url(props.path, { ...fullQuery.value, format: format.value, columns: keys.join(',') }), { credentials: 'include', headers: { Accept: '*/*' } });
        if (!res.ok) {
            const body = await res.json().catch(() => null);
            throw new Error(body?.error?.message ?? body?.message ?? 'Export failed. Please try again.');
        }
        const blob = await res.blob();
        const name = /filename="?([^";]+)"?/.exec(res.headers.get('content-disposition') ?? '')?.[1] ?? `${preview.value?.filename ?? 'export'}.${format.value}`;
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = name;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(a.href), 2000);
        toast.success(`${FORMATS[format.value].label} downloaded`, { description: `${preview.value?.total ?? 0} rows · ${keys.length} columns` });
        open.value = false;
    } catch (e) {
        toast.error(e.message || 'Export failed.');
    } finally {
        downloading.value = false;
    }
}
const cell = 'border border-[oklch(0.86_0_0)] px-2 py-1 whitespace-nowrap';
</script>

<template>
    <Button variant="outline" size="sm" @click="open = true"><Download /> {{ label }}</Button>
    <DialogRoot :open="open" @update:open="(v) => !v && !downloading && (open = false)">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-black/45 backdrop-blur-[2px] data-[state=open]:animate-fade-in" />
            <DialogContent
                class="fixed inset-x-0 bottom-0 z-50 flex max-h-[94dvh] flex-col overflow-hidden rounded-t-2xl border bg-popover shadow-2xl outline-none data-[state=open]:animate-rise sm:inset-x-auto sm:bottom-auto sm:left-1/2 sm:top-1/2 sm:h-[min(760px,90dvh)] sm:w-[min(1180px,94vw)] sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-2xl"
            >
                <div class="flex items-start justify-between gap-4 border-b px-5 py-4">
                    <div class="min-w-0">
                        <DialogTitle class="truncate text-base font-semibold">Export {{ preview?.title ?? '' }}</DialogTitle>
                        <DialogDescription class="text-[13px] text-muted-foreground">
                            {{ preview ? `${preview.total.toLocaleString()} row${preview.total === 1 ? '' : 's'} with your current filters` : 'Preparing preview…' }}
                        </DialogDescription>
                    </div>
                    <DialogClose class="grid size-8 shrink-0 place-items-center rounded-md text-muted-foreground hover:bg-muted" aria-label="Close"><X class="size-4" /></DialogClose>
                </div>

                <div class="grid min-h-0 flex-1 overflow-y-auto md:grid-cols-[280px_1fr] md:overflow-hidden">
                    <aside class="space-y-5 border-b p-5 md:overflow-y-auto md:border-b-0 md:border-r">
                        <section>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Format</p>
                            <div class="grid grid-cols-3 gap-2 md:grid-cols-1">
                                <button
                                    v-for="f in formats"
                                    :key="f"
                                    type="button"
                                    :aria-pressed="format === f"
                                    :class="cn('flex items-center gap-3 rounded-lg border p-2.5 text-left transition-all', format === f ? 'border-primary bg-primary-soft/50 ring-1 ring-primary' : 'hover:border-input hover:bg-muted/50')"
                                    @click="format = f"
                                >
                                    <span :class="cn('grid size-8 shrink-0 place-items-center rounded-md', format === f ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground')">
                                        <component :is="FORMATS[f].icon" class="size-4" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-medium">{{ FORMATS[f].label }}</span>
                                        <span class="hidden truncate text-xs text-muted-foreground md:block">{{ FORMATS[f].hint }}</span>
                                    </span>
                                </button>
                            </div>
                        </section>

                        <section v-if="variants && variants.length > 1">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Rows</p>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="(v, i) in variants"
                                    :key="v.label"
                                    type="button"
                                    :class="cn('h-7 rounded-full border px-3 text-[13px] font-medium transition-colors', variant === i ? 'border-primary bg-primary text-primary-foreground' : 'hover:bg-muted')"
                                    @click="variant = i"
                                >
                                    {{ v.label }}
                                </button>
                            </div>
                        </section>

                        <section>
                            <div class="mb-2 flex items-center justify-between">
                                <p class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                    Columns <span class="tabular font-normal normal-case">({{ visible.length }}/{{ cols.length }})</span>
                                </p>
                                <div class="flex gap-2 text-xs font-medium">
                                    <button type="button" class="text-primary hover:underline" @click="selected = new Set(cols.map((c) => c.key))">All</button>
                                    <button type="button" class="text-muted-foreground hover:text-foreground hover:underline" @click="selected = new Set()">None</button>
                                </div>
                            </div>
                            <div v-if="pending && !preview" class="space-y-2"><Skeleton v-for="i in 8" :key="i" class="h-7" /></div>
                            <ul v-else class="space-y-0.5">
                                <li v-for="c in cols" :key="c.key">
                                    <label class="flex h-8 cursor-pointer items-center gap-2.5 rounded-md px-2 text-sm hover:bg-muted">
                                        <CheckboxBox :model-value="!!selected?.has(c.key)" @update:model-value="toggle(c.key)" />
                                        <span :class="cn('flex-1 truncate', !selected?.has(c.key) && 'text-muted-foreground line-through decoration-muted-foreground/40')">{{ c.header }}</span>
                                        <span v-if="c.money" class="text-[11px] text-muted-foreground">$</span>
                                    </label>
                                </li>
                            </ul>
                        </section>
                    </aside>

                    <section class="flex min-h-[320px] min-w-0 flex-col bg-muted/40 md:min-h-0">
                        <div class="flex items-center justify-between gap-2 px-5 pb-2 pt-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Preview · {{ FORMATS[format].label }}</p>
                            <p v-if="preview && preview.total > preview.rows.length" class="text-xs text-muted-foreground">First {{ preview.rows.length }} of {{ preview.total.toLocaleString() }} rows</p>
                        </div>
                        <div class="min-h-0 flex-1 overflow-auto px-5 pb-5">
                            <Skeleton v-if="pending && !preview" class="h-full min-h-72 w-full" />
                            <div v-else-if="previewError" class="grid h-full place-items-center text-sm text-danger">{{ previewError.message }}</div>
                            <div v-else-if="!visible.length" class="grid h-full min-h-60 place-items-center rounded-lg border border-dashed text-sm text-muted-foreground">Select at least one column to export.</div>

                            <div v-else-if="format === 'xlsx'" class="inline-block min-w-full animate-fade-in overflow-hidden rounded-md border bg-white text-[12px] text-[#1f2937] shadow-[var(--shadow-card)]">
                                <table class="border-collapse">
                                    <thead>
                                        <tr class="bg-[#f3f4f6] text-[11px] text-[#6b7280]">
                                            <th class="w-10 border border-[oklch(0.86_0_0)]" />
                                            <th v-for="(c, i) in visible" :key="c.key" class="border border-[oklch(0.86_0_0)] px-2 py-0.5 font-normal" :style="{ minWidth: `${Math.max(64, c.width * 7)}px` }">{{ letters(i) }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td :class="cn(cell, 'bg-[#f3f4f6] text-center text-[11px] text-[#6b7280]')">1</td>
                                            <td :class="cn(cell, 'text-[14px] font-bold')" :colspan="visible.length">{{ preview.title }}</td>
                                        </tr>
                                        <tr>
                                            <td :class="cn(cell, 'bg-[#f3f4f6] text-center text-[11px] text-[#6b7280]')">2</td>
                                            <td :class="cn(cell, 'italic text-[#6b7280]')" :colspan="visible.length">{{ preview.subtitle ? `${preview.subtitle} · ` : '' }}{{ preview.total }} rows</td>
                                        </tr>
                                        <tr>
                                            <td :class="cn(cell, 'bg-[#f3f4f6] text-center text-[11px] text-[#6b7280]')">3</td>
                                            <td v-for="c in visible" :key="c.key" :class="cn(cell, 'bg-[#0d0d0d] font-semibold text-white')">{{ c.header }}</td>
                                        </tr>
                                        <tr v-for="(r, i) in preview.rows" :key="i">
                                            <td :class="cn(cell, 'bg-[#f3f4f6] text-center text-[11px] text-[#6b7280]')">{{ i + 4 }}</td>
                                            <td v-for="c in visible" :key="c.key" :class="cn(cell, c.align === 'right' && 'text-right tabular-nums')">{{ r[c.key] }}</td>
                                        </tr>
                                        <tr v-if="totals" class="font-bold">
                                            <td :class="cn(cell, 'bg-[#f3f4f6] text-center text-[11px] font-normal text-[#6b7280]')">{{ preview.rows.length + 4 }}</td>
                                            <td v-for="(v, i) in totals" :key="visible[i].key" :class="cn(cell, visible[i].align === 'right' && 'text-right tabular-nums')">{{ v }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div v-else-if="format === 'csv'" class="flex min-h-full animate-fade-in flex-col overflow-hidden rounded-md border bg-card shadow-[var(--shadow-card)]">
                                <div class="scrollbar-pretty flex-1 overflow-auto">
                                    <table class="border-separate border-spacing-0 font-mono text-[12px] leading-[1.9]">
                                        <tbody>
                                            <tr v-for="(cells, i) in csvLines" :key="i" :class="cn('group/row', i === 0 && 'sticky top-0 z-10')">
                                                <td :class="cn('sticky left-0 select-none border-r bg-card px-3 text-right text-muted-foreground/60', i === 0 && 'bg-muted', totals && i === csvLines.length - 1 && 'border-t')">{{ i + 1 }}</td>
                                                <td
                                                    v-for="(v, j) in cells"
                                                    :key="j"
                                                    :class="cn('whitespace-pre pl-3 pr-0.5 group-hover/row:bg-foreground/[0.03]', CSV_TINTS[j % CSV_TINTS.length], i === 0 && 'bg-muted font-semibold', totals && i === csvLines.length - 1 && 'border-t font-semibold', j === cells.length - 1 && 'pr-4')"
                                                >
                                                    {{ v }}<span v-if="j < cells.length - 1" class="text-muted-foreground/40">,</span>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <p class="border-t bg-muted/40 px-3 py-1.5 text-[11px] text-muted-foreground">
                                    {{ preview.total > preview.rows.length ? `First ${preview.rows.length} of ${preview.total} rows · ` : '' }}UTF-8, comma-separated · opens in Excel, Numbers and Google Sheets
                                </p>
                            </div>

                            <div v-else class="flex min-h-full animate-fade-in justify-center py-2">
                                <div
                                    :class="cn('w-full rounded-sm bg-white p-[4%] text-[#111827] shadow-[0_2px_6px_rgb(0_0_0/0.12),0_18px_40px_-12px_rgb(0_0_0/0.35)]', landscape ? 'max-w-[900px]' : 'max-w-[640px]')"
                                    :style="{ aspectRatio: landscape ? '11 / 8.5' : '8.5 / 11' }"
                                >
                                    <div class="mb-4 flex items-start justify-between border-b border-[#e5e7eb] pb-3">
                                        <div>
                                            <p class="text-[15px] font-bold tracking-tight">{{ preview.title }}</p>
                                            <p v-if="preview.subtitle" class="text-[10px] text-[#6b7280]">{{ preview.subtitle }}</p>
                                        </div>
                                        <div class="text-right text-[9px] leading-tight text-[#6b7280]">
                                            <p class="font-bold text-[#111827]">TattooMe</p>
                                            <p>Exported {{ today }}</p>
                                            <p>{{ preview.total }} rows</p>
                                        </div>
                                    </div>
                                    <table class="w-full table-fixed border-collapse" :style="{ fontSize: `${visible.length > 9 ? 7 : 8}px` }">
                                        <colgroup><col v-for="c in visible" :key="c.key" :style="{ width: `${(c.width / totalWidth) * 100}%` }" /></colgroup>
                                        <thead>
                                            <tr class="bg-[#0d0d0d] text-white">
                                                <th v-for="c in visible" :key="c.key" :class="cn('truncate px-1 py-1 font-semibold', c.align === 'right' ? 'text-right' : 'text-left')">{{ c.header }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(r, i) in preview.rows.slice(0, landscape ? 14 : 22)" :key="i" :class="i % 2 ? 'bg-[#f4f4f5]' : ''">
                                                <td v-for="c in visible" :key="c.key" :class="cn('truncate px-1 py-[3px]', c.align === 'right' && 'text-right tabular-nums')">{{ r[c.key] }}</td>
                                            </tr>
                                            <tr v-if="totals" class="border-t border-[#111827] font-bold">
                                                <td v-for="(v, i) in totals" :key="visible[i].key" :class="cn('truncate px-1 py-1', visible[i].align === 'right' && 'text-right tabular-nums')">{{ v }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <p v-if="preview.rows.length > (landscape ? 14 : 22)" class="mt-2 text-center text-[8px] text-[#9ca3af]">… continues on the next pages</p>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t bg-card px-5 pb-[max(env(safe-area-inset-bottom),0.75rem)] pt-3">
                    <p class="text-[13px] text-muted-foreground">{{ visible.length }} column{{ visible.length === 1 ? '' : 's' }} · {{ (preview?.total ?? 0).toLocaleString() }} rows</p>
                    <div class="flex gap-2">
                        <Button variant="outline" :disabled="downloading" @click="open = false">Cancel</Button>
                        <Button :loading="downloading" loading-text="Preparing file" :disabled="!visible.length || pending || !!previewError" @click="download"><Download /> Download {{ FORMATS[format].label }}</Button>
                    </div>
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
