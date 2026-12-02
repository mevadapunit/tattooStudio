<script setup>
import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import { onBeforeRouteLeave, useRouter } from 'vue-router';
import { ArrowDown, ArrowLeft, ArrowUp, ChevronRight, Copy, ExternalLink, Eye, EyeOff, History, Loader2, Redo2, RotateCcw, Save, Trash2, Undo2 } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtAgo, fmtDateTime } from '@/lib/format';
import { toast } from '@/lib/toast';
import { cn } from '@/lib/utils';
import { APP_PAGE_FIELDS } from '@/lib/site/app-pages';
import { forgetSitePages, loadChrome, MSG } from '@/lib/site/store';
import {
    BLOCK_LABEL, LINKS_LIST, blockLabel, contentStats, getAt, insertAt, listLength, moveAt, newBlock, patchStyle, plainText, removeAt, seoChecks, seoScore, sitePathProblem, splitAddr, toDraft, trail, updateAt,
} from '@/lib/site/editor-model';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Sheet from '@/components/ui/Sheet.vue';
import Tooltip from '@/components/ui/Tooltip.vue';
import Segmented from '@/components/data/Segmented.vue';
import BlockInspector from '@/components/site/admin/BlockInspector.vue';
import Group from '@/components/site/admin/Group.vue';
import LayoutPicker from '@/components/site/admin/LayoutPicker.vue';
import MediaField from '@/components/site/admin/MediaField.vue';
import NumberField from '@/components/site/admin/NumberField.vue';
import Outline from '@/components/site/admin/Outline.vue';
import PreviewFrame from '@/components/site/admin/PreviewFrame.vue';
import RichText from '@/components/site/admin/RichText.vue';
import Row from '@/components/site/admin/Row.vue';
import SaveSectionDialog from '@/components/site/admin/SaveSectionDialog.vue';
import ScoreDot from '@/components/site/admin/ScoreDot.vue';
import SeoPanel from '@/components/site/admin/SeoPanel.vue';
import TextField from '@/components/site/admin/TextField.vue';
import TextStyleFields from '@/components/site/admin/TextStyleFields.vue';

// Admin › Site pages › edit (components/admin/site-pages/editor.tsx): settings on the left (content blocks,
// banner, SEO), the live page on the right at desktop / tablet / phone width. Nothing reaches the website
// until "Save & publish".
const props = defineProps({ id: { type: [String, Number], required: true } });
const router = useRouter();
const PANEL_KEY = 'tm-site-editor-panel';
const PANEL_DEFAULT = 520;
const clampPanel = (w) => Math.round(Math.min(Math.max(w, 380), window.innerWidth * 0.6));
const clone = (v) => (v === undefined ? v : JSON.parse(JSON.stringify(v)));

const state = ref('loading');
const base = ref(null);
const draft = shallowRef(null);
const saved = shallowRef(null);
const tab = ref('content');
const device = ref('desktop');
const selected = ref(null);
const hovered = ref(null);
const saving = ref(false);
const revOpen = ref(false);
const mobilePane = ref('edit');
const libraryAt = ref(null);
const saveSection = ref(null);
const version = ref(0);
const history = { past: [], future: [], lastKey: '', lastAt: 0 };
const steps = ref({ undo: 0, redo: 0 });
const syncSteps = () => (steps.value = { undo: history.past.length, redo: history.future.length });
const links = ref([]);
const panelW = ref(PANEL_DEFAULT);

async function load() {
    state.value = 'loading';
    try {
        const p = await api.get(`/site/admin/pages/${props.id}`);
        base.value = p;
        draft.value = toDraft(p);
        saved.value = toDraft(p);
        history.past = [];
        history.future = [];
        syncSteps();
        tab.value = p.kind === 'APP' ? (APP_PAGE_FIELDS[p.path]?.length ? 'text' : 'banner') : 'content';
        document.title = `Edit ${p.title} · TattooMe`;
        state.value = 'ready';
    } catch {
        state.value = 'error';
    }
}
onMounted(() => {
    load();
    api.get('/site/admin/pages/links').then((l) => (links.value = l)).catch(() => {});
    try {
        const w = Number(localStorage.getItem(PANEL_KEY));
        panelW.value = w ? clampPanel(w) : PANEL_DEFAULT;
    } catch {
        /* default width */
    }
});
watch(() => props.id, load);

const page = computed(() => base.value);
const isPart = computed(() => page.value?.kind === 'PART');
const isContent = computed(() => page.value?.kind !== 'APP');
const backHref = computed(() => (isPart.value ? '/admin/site-pages/header-footer' : '/admin/site-pages'));
const fieldDefs = computed(() => APP_PAGE_FIELDS[page.value?.path] ?? []);
const dirty = computed(() => !!draft.value && JSON.stringify(draft.value) !== JSON.stringify(saved.value));
const blocks = computed(() => draft.value?.blocks ?? []);
const pageImages = computed(() => contentStats(draft.value?.blocks).imgs);
const selectedBlock = computed(() => (selected.value ? getAt(blocks.value, selected.value) : null));
const checks = computed(() => (draft.value ? seoChecks(draft.value, page.value.kind === 'APP' ? 'APP' : 'CONTENT') : []));
const score = computed(() => (checks.value.length ? seoScore(checks.value) : 0));
const pathProblem = computed(() => (!page.value || page.value.lockedPath || draft.value.path === base.value.path ? null : sitePathProblem(draft.value.path)));

/** Every change goes through here; typing in one field within 1.5 s counts as one undo step. */
function setDraft(fn, key = '') {
    const d = draft.value;
    const next = fn(d);
    if (next === d) return;
    const now = Date.now();
    if (!(key && key === history.lastKey && now - history.lastAt < 1500)) {
        history.past.push(d);
        if (history.past.length > 100) history.past.shift();
    }
    history.future = [];
    history.lastKey = key;
    history.lastAt = now;
    draft.value = next;
    syncSteps();
}
const set = (patch, key = Object.keys(patch).join(',')) => setDraft((d) => ({ ...d, ...patch }), key);
const setBlocks = (fn, key = '') => setDraft((d) => ({ ...d, blocks: fn(d.blocks ?? []) }), key);
const setHero = (patch, key = 'hero') => setDraft((d) => ({ ...d, hero: { ...(d.hero ?? {}), ...patch } }), key);
const setField = (k, v) => setDraft((d) => ({ ...d, fields: { ...(d.fields ?? {}), [k]: v } }), `field:${k}`);

function undo() {
    const prev = history.past.pop();
    if (!prev) return;
    history.future.push(draft.value);
    draft.value = prev;
    history.lastKey = '';
    version.value++;
    syncSteps();
}
function redo() {
    const next = history.future.pop();
    if (!next) return;
    history.past.push(draft.value);
    draft.value = next;
    history.lastKey = '';
    version.value++;
    syncSteps();
}

const warn = (e) => dirty.value && e.preventDefault();
let leaving = false;
onBeforeRouteLeave(async () => {
    if (!dirty.value || leaving) return true;
    return await confirmAction({ title: 'Leave without saving?', description: 'Your changes to this page will be lost.', confirmLabel: 'Leave', tone: 'danger' });
});

async function save(extra = {}) {
    if (pathProblem.value) {
        tab.value = 'seo';
        toast.error(pathProblem.value);
        return false;
    }
    if (!plainText(draft.value.title)) {
        toast.error('Give the page a name.');
        return false;
    }
    saving.value = true;
    const body = { ...draft.value, ...extra };
    try {
        const r = await api.put(`/site/admin/pages/${page.value.id}`, {
            title: body.title,
            path: body.path,
            hero: body.hero,
            blocks: isContent.value ? body.blocks : undefined,
            fields: isContent.value ? undefined : body.fields,
            seoTitle: body.seoTitle || null,
            seoDescription: body.seoDescription || null,
            ogImage: body.ogImage || null,
            noindex: body.noindex,
            status: body.status,
            baseUpdatedAt: base.value.updatedAt,
        });
        const moved = r.page.path !== r.page.oldPath;
        forgetSitePages();
        if (isPart.value) loadChrome(true);
        saved.value = body;
        draft.value = body;
        base.value = { ...base.value, ...body, updatedAt: r.page.updatedAt, redirects: moved ? [`/${r.page.oldPath}`, ...base.value.redirects.filter((x) => x !== `/${r.page.path}`)] : base.value.redirects };
        toast.success(isPart.value ? 'Footer design saved. It shows on the website while the footer is set to Custom design.' : moved ? `${r.message} Old address /${r.page.oldPath} now redirects here.` : r.message);
        return true;
    } catch (e) {
        if (isApiError(e) && e.code === 'CONFLICT' && !e.meta?.fields) toast.error(e.message, { duration: 10000 });
        else {
            if (e.fields?.path || e.meta?.fields?.path) tab.value = 'seo';
            toast.error(e.message);
        }
        return false;
    } finally {
        saving.value = false;
    }
}

function onKey(e) {
    const mod = e.metaKey || e.ctrlKey;
    if (!mod || state.value !== 'ready') return;
    if (e.key.toLowerCase() === 's') {
        e.preventDefault();
        if (!saving.value) save();
    }
    const inField = e.target?.closest?.('input, textarea, [contenteditable=true]');
    if (!inField && e.key.toLowerCase() === 'z') {
        e.preventDefault();
        if (e.shiftKey) redo();
        else undo();
    }
}
onMounted(() => {
    window.addEventListener('keydown', onKey);
    window.addEventListener('beforeunload', warn);
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    window.removeEventListener('beforeunload', warn);
});

async function toggleStatus() {
    const publish = draft.value.status === 'HIDDEN';
    const ok = await confirmAction({
        title: publish ? 'Publish this page?' : 'Hide this page from the website?',
        description: publish ? `It goes live at /${draft.value.path}${dirty.value ? ', with your unsaved changes' : ''}.` : `Visitors to /${draft.value.path} will see “page not found” until you publish it again.${dirty.value ? ' Your unsaved changes are saved too.' : ''}`,
        confirmLabel: publish ? 'Publish' : 'Hide page',
        tone: publish ? 'primary' : 'danger',
    });
    if (ok) await save({ status: publish ? 'PUBLISHED' : 'HIDDEN' });
}
async function discard() {
    if (!(await confirmAction({ title: 'Discard unsaved changes?', description: 'The page goes back to its last saved version.', confirmLabel: 'Discard', tone: 'danger' }))) return;
    draft.value = saved.value;
    history.past = [];
    history.future = [];
    history.lastKey = '';
    syncSteps();
    version.value++;
}
async function goBack() {
    if (dirty.value && !(await confirmAction({ title: 'Leave without saving?', description: 'Your changes to this page will be lost.', confirmLabel: 'Leave', tone: 'danger' }))) return;
    leaving = true;
    router.push(backHref.value);
}
async function removeRedirect(from) {
    if (!(await confirmAction({ title: `Stop redirecting ${from}?`, description: 'Visitors using the old address will get “page not found”.', confirmLabel: 'Remove redirect', tone: 'danger' }))) return;
    try {
        const r = await api.delete(`/site/admin/pages/${page.value.id}/redirects`, { fromPath: from });
        forgetSitePages();
        base.value = { ...base.value, redirects: base.value.redirects.filter((x) => x !== from) };
        toast.success(r.message);
    } catch (e) {
        toast.error(e.message);
    }
}

// Block actions (outline + inspector).
const actions = {
    select: (addr) => {
        selected.value = addr;
        tab.value = 'content';
        mobilePane.value = 'edit';
    },
    move: (addr, dir) => {
        let to = addr;
        setBlocks((b) => {
            const r = moveAt(b, addr, dir);
            to = r.addr;
            return r.blocks;
        });
        if (selected.value === addr) selected.value = to;
    },
    duplicate: (addr) => {
        const { parent, index } = splitAddr(addr);
        setBlocks((b) => {
            const src = getAt(b, addr);
            return src ? insertAt(b, parent, index + 1, clone(src)) : b;
        });
        selected.value = [parent, index + 1].filter((x) => x !== '').join('.');
    },
    remove: async (addr) => {
        const b = getAt(blocks.value, addr);
        if (!b) return;
        const ok = await confirmAction({ title: `Delete this ${(BLOCK_LABEL[b.t] ?? b.t).toLowerCase()}?`, description: 'You can undo it (Ctrl+Z) until you leave the page; it disappears from the website when you save.', confirmLabel: 'Delete', tone: 'danger' });
        if (!ok) return;
        setBlocks((list) => removeAt(list, addr));
        if (selected.value && (selected.value === addr || selected.value.startsWith(`${addr}.`))) selected.value = null;
    },
    add: (parent, index, t) => {
        setBlocks((b) => insertAt(b, parent, index, newBlock(t)));
        selected.value = [parent, index].filter((x) => x !== '').join('.');
        version.value++;
    },
    library: (index) => (libraryAt.value = Math.max(0, Math.min(index, blocks.value.length))),
};
function insertSection(block) {
    const at = Math.min(libraryAt.value ?? blocks.value.length, blocks.value.length);
    setBlocks((b) => insertAt(b, '', Math.min(at, b.length), block));
    selected.value = String(at);
    tab.value = 'content';
    mobilePane.value = 'edit';
    version.value++;
}
const libraryOpen = computed({ get: () => libraryAt.value !== null, set: (v) => !v && (libraryAt.value = null) });

const previewPayload = computed(() => {
    const d = draft.value;
    if (!d) return null;
    if (isPart.value) return { part: 'footer', blocks: d.blocks };
    if (isContent.value) return { title: d.title, hero: d.hero, blocks: d.blocks };
    return { hero: d.hero, fields: Object.fromEntries(fieldDefs.value.map((f) => [f.key, d.fields?.[f.key] ?? ''])) };
});
const liveUrl = computed(() => (isPart.value ? '/' : `/${base.value?.path ?? ''}`));
const tabs = computed(() =>
    [
        ['content', 'Content', isContent.value],
        ['text', 'Page text', !isContent.value && fieldDefs.value.length > 0],
        ['banner', 'Banner', !isPart.value],
        ['seo', 'SEO & address', !isPart.value],
    ].filter(([, , show]) => show),
);

// Settings panel width (drag the handle; remembered in this browser).
function savePanelW(w) {
    panelW.value = clampPanel(w);
    try {
        localStorage.setItem(PANEL_KEY, String(panelW.value));
    } catch {
        /* not stored */
    }
}
function startResize(e) {
    e.preventDefault();
    const x0 = e.clientX;
    const w0 = panelW.value;
    const move = (ev) => (panelW.value = clampPanel(w0 + ev.clientX - x0));
    const up = (ev) => {
        savePanelW(w0 + ev.clientX - x0);
        window.removeEventListener('pointermove', move);
        window.removeEventListener('pointerup', up);
        document.body.style.cursor = '';
        document.body.style.userSelect = '';
    };
    document.body.style.cursor = 'col-resize';
    document.body.style.userSelect = 'none';
    window.addEventListener('pointermove', move);
    window.addEventListener('pointerup', up);
}

const overlay = computed(() => (draft.value?.hero?.s?.overlay ?? 'rgb(0, 0, 0)/0.6').split('/'));
const setOverlay = (color, opacity) => setHero({ s: patchStyle(draft.value.hero?.s, { overlay: `${color || 'rgb(0, 0, 0)'}/${opacity ?? '0.6'}` }) }, 'hero.ov');

// ── Revisions ──
const revisions = ref(null);
const revLoading = ref(null);
watch(revOpen, async (v) => {
    if (!v) return;
    revisions.value = null;
    try {
        revisions.value = await api.get(`/site/admin/pages/${page.value.id}/revisions`);
    } catch (e) {
        revisions.value = [];
        toast.error(e.message);
    }
});
async function loadRevision(r) {
    // The sheet closes first: the confirm dialog must not sit under its overlay.
    revOpen.value = false;
    if (!(await confirmAction({ title: 'Load this version into the editor?', description: "It replaces what's in the editor now (you can still undo).", confirmLabel: 'Load version' }))) return;
    revLoading.value = r.id;
    try {
        const { data: v } = await api.get(`/site/admin/pages/${page.value.id}/revisions/${r.id}`);
        setDraft(
            (d) => ({
                ...d,
                title: v.title,
                path: v.path,
                hero: v.hero ?? {},
                ...(v.blocks ? { blocks: v.blocks } : {}),
                fields: v.fields && !Array.isArray(v.fields) ? v.fields : {},
                seoTitle: v.seoTitle ?? '',
                seoDescription: v.seoDescription ?? '',
                ogImage: v.ogImage ?? '',
                noindex: !!v.noindex,
            }),
            '',
        );
        version.value++;
        revOpen.value = false;
        toast.success('Earlier version loaded into the editor. Check the preview, then save to restore it.');
    } catch (e) {
        toast.error(e.message);
    } finally {
        revLoading.value = null;
    }
}
const origin = window.location.origin;
const DEVICES = [{ value: 'desktop', label: 'Desktop' }, { value: 'tablet', label: 'Tablet' }, { value: 'phone', label: 'Phone' }];
</script>

<template>
    <div v-if="state === 'loading'" class="grid h-[70vh] place-items-center text-muted-foreground"><Loader2 class="size-6 animate-spin" /></div>
    <div v-else-if="state === 'error'" class="py-20 text-center">
        <p class="font-semibold">This page couldn't be loaded.</p>
        <Button class="mt-4" variant="outline" @click="load">Try again</Button>
    </div>
    <div v-else class="flex h-[calc(100dvh-56px-60px)] min-h-[480px] flex-col gap-3 overflow-hidden p-3 sm:p-4 lg:h-[calc(100dvh-56px)] lg:p-5">
        <datalist :id="LINKS_LIST"><option v-for="l in links" :key="l.path" :value="l.path">{{ l.title }}</option></datalist>

        <!-- Top bar -->
        <div class="flex shrink-0 flex-wrap items-center gap-2 rounded-xl border bg-card px-3 py-2 shadow-xs sm:px-4">
            <Button variant="ghost" size="icon-sm" aria-label="Back to site pages" @click="goBack"><ArrowLeft /></Button>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <h1 class="truncate text-[15px] font-semibold">{{ plainText(draft.title) || 'Untitled page' }}</h1>
                    <Badge v-if="isPart" tone="info">Footer</Badge>
                    <Badge v-else :tone="draft.status === 'PUBLISHED' ? 'success' : 'warning'" dot>{{ draft.status === 'PUBLISHED' ? 'Published' : 'Hidden' }}</Badge>
                    <Badge v-if="!isContent" tone="info">App page</Badge>
                    <Badge v-if="dirty" tone="accent">Unsaved</Badge>
                </div>
                <p class="truncate font-mono text-[11px] text-muted-foreground">
                    <span v-if="isPart" class="font-sans">Shown at the bottom of every page</span><template v-else>/{{ draft.path }}</template>
                    <span v-if="base.updatedBy" class="font-sans"> · saved {{ fmtAgo(base.updatedAt) }} by {{ base.updatedBy }}</span>
                </p>
            </div>
            <Segmented v-model="device" label="Preview width" :options="DEVICES" class="hidden md:inline-flex" />
            <div class="flex items-center gap-0.5">
                <Tooltip content="Undo (Ctrl+Z)"><Button variant="ghost" size="icon-sm" aria-label="Undo" :disabled="!steps.undo" @click="undo"><Undo2 /></Button></Tooltip>
                <Tooltip content="Redo (Ctrl+Shift+Z)"><Button variant="ghost" size="icon-sm" aria-label="Redo" :disabled="!steps.redo" @click="redo"><Redo2 /></Button></Tooltip>
                <Tooltip content="Earlier versions"><Button variant="ghost" size="icon-sm" aria-label="Earlier versions" @click="revOpen = true"><History /></Button></Tooltip>
                <Tooltip content="Open the live page"><Button variant="ghost" size="icon-sm" aria-label="Open the live page" :href="liveUrl" target="_blank" rel="noopener noreferrer"><ExternalLink /></Button></Tooltip>
            </div>
            <Button v-if="dirty" variant="ghost" size="sm" @click="discard"><RotateCcw /> Discard</Button>
            <Button v-if="isContent && !isPart" variant="outline" size="sm" :disabled="saving" @click="toggleStatus">
                <template v-if="draft.status === 'HIDDEN'"><Eye /> Publish</template><template v-else><EyeOff /> Hide</template>
            </Button>
            <Button size="sm" :disabled="saving || !dirty" @click="save()">
                <Loader2 v-if="saving" class="animate-spin" /><Save v-else /> {{ draft.status === 'PUBLISHED' || isPart ? 'Save & publish' : 'Save' }}
            </Button>
        </div>

        <!-- Phone: switch between settings and preview -->
        <div class="flex shrink-0 items-center gap-2 rounded-xl border bg-card px-3 py-1.5 md:hidden">
            <Segmented v-model="mobilePane" :options="[{ value: 'edit', label: 'Edit' }, { value: 'preview', label: 'Preview' }]" />
            <Segmented v-if="mobilePane === 'preview'" v-model="device" :options="DEVICES" />
        </div>

        <div class="flex min-h-0 flex-1">
            <!-- Settings -->
            <aside
                :class="cn('flex w-full min-w-0 flex-col overflow-hidden rounded-xl border bg-card shadow-xs md:w-[var(--panel-w)] md:shrink-0', mobilePane === 'preview' && 'hidden md:flex')"
                :style="{ '--panel-w': `${panelW}px` }"
            >
                <div class="flex shrink-0 gap-1 border-b px-3 py-2">
                    <button
                        v-for="[v, label] in tabs"
                        :key="v"
                        type="button"
                        :class="cn('inline-flex h-8 items-center gap-1.5 rounded-md px-3 text-[13px] font-medium transition-colors', tab === v ? 'bg-primary/12 text-primary' : 'text-muted-foreground hover:bg-muted hover:text-foreground')"
                        @click="tab = v"
                    >
                        {{ label }}<ScoreDot v-if="v === 'seo'" :score="score" />
                    </button>
                </div>

                <div class="scrollbar-pretty min-h-0 flex-1 overflow-y-auto">
                    <template v-if="tab === 'content' && isContent">
                        <div v-if="selected && selectedBlock">
                            <div class="sticky top-0 z-10 border-b bg-card/95 px-3 py-2 backdrop-blur">
                                <nav aria-label="Block path" class="flex flex-wrap items-center gap-0.5 text-[12px]">
                                    <button type="button" class="rounded px-1.5 py-0.5 text-muted-foreground hover:bg-muted hover:text-foreground" @click="selected = null">{{ isPart ? 'Footer' : 'Page' }}</button>
                                    <span v-for="t in trail(blocks, selected)" :key="`${t.addr}-${t.item ?? ''}`" class="inline-flex items-center gap-0.5">
                                        <ChevronRight class="size-3 text-muted-foreground" />
                                        <button type="button" :class="cn('rounded px-1.5 py-0.5 hover:bg-muted', t.addr === selected ? 'font-semibold' : 'text-muted-foreground')" @click="selected = t.addr">
                                            {{ blockLabel(t.block) }}{{ t.item !== undefined ? ` · Q${t.item + 1}` : '' }}
                                        </button>
                                    </span>
                                </nav>
                                <div class="mt-1.5 flex items-center gap-1">
                                    <Button size="xs" variant="ghost" @click="selected = null"><ArrowLeft /> Outline</Button>
                                    <span class="flex-1" />
                                    <Button size="icon-xs" variant="ghost" aria-label="Move up" :disabled="splitAddr(selected).index === 0" @click="actions.move(selected, -1)"><ArrowUp /></Button>
                                    <Button size="icon-xs" variant="ghost" aria-label="Move down" :disabled="splitAddr(selected).index >= listLength(blocks, splitAddr(selected).parent) - 1" @click="actions.move(selected, 1)"><ArrowDown /></Button>
                                    <Button size="icon-xs" variant="ghost" aria-label="Duplicate" @click="actions.duplicate(selected)"><Copy /></Button>
                                    <Button size="icon-xs" variant="ghost" aria-label="Delete" class="hover:text-danger" @click="actions.remove(selected)"><Trash2 /></Button>
                                </div>
                            </div>
                            <BlockInspector
                                :key="selected"
                                :block="selectedBlock"
                                :version="version"
                                :page-images="pageImages"
                                :can-save-section="selectedBlock.t === 'section' && !selected.includes('.')"
                                @save-section="saveSection = clone(selectedBlock)"
                                @change="(nb) => setBlocks((b) => updateAt(b, selected, () => nb), `block:${selected}`)"
                            />
                        </div>
                        <template v-else>
                            <p v-if="isPart" class="border-b bg-primary/5 px-4 py-3 text-[12px] text-muted-foreground">
                                Design the footer with sections, like a page. The legal links and company address are always added underneath (privacy laws require them). Colours of the area under it come from Header &amp; footer › Footer.
                            </p>
                            <div v-else class="border-b px-4 py-3">
                                <TextField label="Page name" :maxlength="200" :model-value="draft.title" hint="Shown in the admin list; also the banner title and search title when those are empty." @update:model-value="set({ title: $event })" />
                            </div>
                            <p class="px-4 pt-3 text-[12px] text-muted-foreground">Click a block here or in the preview to edit it.</p>
                            <Outline :blocks="blocks" :selected="selected" :hovered="hovered" :actions="actions" />
                        </template>
                    </template>

                    <div v-if="tab === 'text' && !isContent">
                        <p class="border-b px-4 py-3 text-[12px] text-muted-foreground">Texts and pictures inside this page. Leave a field empty to use the built-in wording (shown as the placeholder).</p>
                        <div v-for="f in fieldDefs" :key="f.key" class="space-y-1.5 border-b px-4 py-3">
                            <Row v-if="f.type === 'rich'" :label="f.label" :hint="f.hint">
                                <RichText
                                    :key="`f-${f.key}-${version}`"
                                    :model-value="draft.fields?.[f.key] || f.default"
                                    :height="f.key === 'policy' ? 460 : 220"
                                    @update:model-value="setField(f.key, plainText($event) && $event !== f.default ? $event : '')"
                                />
                            </Row>
                            <Row v-else-if="f.type === 'image'" :label="f.label" :hint="f.hint">
                                <MediaField :model-value="draft.fields?.[f.key] || f.default" :page-images="pageImages" @update:model-value="setField(f.key, $event === f.default ? '' : $event)" />
                            </Row>
                            <TextField v-else :label="f.label" :hint="f.hint" :model-value="draft.fields?.[f.key] ?? ''" :placeholder="f.default" :mono="f.type === 'url'" :maxlength="f.type === 'url' ? 2048 : 5000" @update:model-value="setField(f.key, $event)" />
                            <Button v-if="draft.fields?.[f.key]" size="xs" variant="ghost" @click="setField(f.key, '')"><RotateCcw /> Use built-in</Button>
                        </div>
                    </div>

                    <div v-if="tab === 'banner'">
                        <div v-if="!isContent" class="border-b px-4 py-3">
                            <TextField label="Page name" :maxlength="200" :model-value="draft.title" hint="Used as the browser tab title when no search title is set." @update:model-value="set({ title: $event })" />
                            <p class="mt-3 rounded-lg bg-muted/60 p-3 text-[12px] text-muted-foreground">
                                This page's body is part of the app (forms, search, maps). Here you manage its banner and SEO. Leave a field empty to keep the built-in text.
                            </p>
                        </div>
                        <Group title="Banner text">
                            <Row label="Title">
                                <RichText :key="`ht-${version}`" variant="inline" dark :model-value="draft.hero?.title ?? ''" :placeholder="isContent ? plainText(draft.title) : 'Built-in title'" @update:model-value="setHero({ title: $event }, 'hero.title')" />
                            </Row>
                            <Row label="Subtitle">
                                <RichText :key="`hi-${version}`" variant="full" :height="220" dark :model-value="draft.hero?.intro ?? ''" placeholder="Optional text under the title" @update:model-value="setHero({ intro: plainText($event) ? $event : '' }, 'hero.intro')" />
                            </Row>
                        </Group>
                        <Group title="Background">
                            <Row label="Background image" hint="Wide photos (1920px+) look best.">
                                <MediaField :model-value="draft.hero?.s?.backgroundImage" :page-images="pageImages" @update:model-value="setHero({ s: patchStyle(draft.hero?.s, { backgroundImage: $event || undefined }) })" />
                            </Row>
                            <template v-if="isContent">
                                <TextField label="Image position" :model-value="draft.hero?.s?.backgroundPosition" placeholder="67% 31%" mono @update:model-value="setHero({ s: patchStyle(draft.hero?.s, { backgroundPosition: $event || undefined }) })" />
                                <Row label="Background video" hint="Plays muted over the image.">
                                    <MediaField kind="video" :model-value="draft.hero?.s?.video" compact @update:model-value="setHero({ s: patchStyle(draft.hero?.s, { video: $event || undefined }) })" />
                                </Row>
                                <div class="grid grid-cols-2 gap-3">
                                    <TextField label="Overlay color" :maxlength="64" :model-value="overlay[0]" mono @update:model-value="setOverlay($event, overlay[1])" />
                                    <NumberField label="Overlay darkness" :min="0" :max="1" :step="0.05" :model-value="Number(overlay[1] ?? 0.6)" hint="0 = none, 1 = solid" @update:model-value="setOverlay(overlay[0], $event ?? 0.6)" />
                                </div>
                            </template>
                        </Group>
                        <Group v-if="isContent" title="Title style" :default-open="false">
                            <TextStyleFields :s="draft.hero?.ts" @set="(p) => setHero({ ts: patchStyle(draft.hero?.ts, p) }, 'hero.ts')" />
                        </Group>
                    </div>

                    <SeoPanel
                        v-if="tab === 'seo'"
                        :draft="draft"
                        :kind="page.kind === 'APP' ? 'APP' : 'CONTENT'"
                        :locked-path="page.lockedPath"
                        :site-url="origin"
                        :redirects="base.redirects"
                        :page-images="pageImages"
                        @set="set"
                        @remove-redirect="removeRedirect"
                    />
                </div>
            </aside>

            <!-- Drag to resize the settings panel (double-click: default width). -->
            <div
                role="separator"
                aria-orientation="vertical"
                aria-label="Resize the settings panel"
                tabindex="0"
                title="Drag to resize"
                class="group hidden w-3 shrink-0 cursor-col-resize items-center justify-center md:flex"
                @pointerdown="startResize"
                @dblclick="savePanelW(PANEL_DEFAULT)"
                @keydown.left="savePanelW(panelW - 20)"
                @keydown.right="savePanelW(panelW + 20)"
            >
                <span class="h-10 w-1 rounded-full bg-border transition-colors group-hover:bg-primary group-focus-visible:bg-primary" />
            </div>
            <section :class="cn('relative min-h-0 min-w-0 flex-1 overflow-hidden rounded-xl border bg-muted/40 shadow-xs', mobilePane === 'edit' && 'hidden md:block')" aria-label="Live preview">
                <PreviewFrame
                    :src="isContent ? '/site-preview' : liveUrl"
                    :device="device"
                    :type="isContent ? MSG.data : MSG.hero"
                    :payload="previewPayload"
                    :selected="isContent ? selected : null"
                    @select="actions.select"
                    @hover="hovered = $event"
                    @insert="isContent && actions.library($event)"
                />
            </section>
        </div>

        <LayoutPicker v-if="isContent" v-model:open="libraryOpen" @pick="insertSection" />
        <SaveSectionDialog :block="saveSection" @close="saveSection = null" />

        <Sheet v-model:open="revOpen" title="Earlier versions" description="A copy is kept each time the page is saved (last 30). Loading one puts it in the editor; nothing changes on the website until you save.">
            <div v-if="revisions === null" class="grid h-40 place-items-center text-muted-foreground"><Loader2 class="size-5 animate-spin" /></div>
            <p v-else-if="!revisions.length" class="py-10 text-center text-sm text-muted-foreground">No earlier versions yet. They appear after the first save.</p>
            <ul v-else class="divide-y rounded-xl border">
                <li v-for="r in revisions" :key="r.id" class="flex items-center gap-3 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium">{{ fmtDateTime(r.createdAt) }}</p>
                        <p class="truncate text-xs text-muted-foreground">{{ r.by ?? 'Imported' }} · {{ plainText(r.title) }} · /{{ r.path }} · {{ r.blockCount }} blocks</p>
                    </div>
                    <Button size="sm" variant="outline" :disabled="revLoading !== null" @click="loadRevision(r)"><Loader2 v-if="revLoading === r.id" class="animate-spin" /><RotateCcw v-else /> Load</Button>
                </li>
            </ul>
        </Sheet>
    </div>
</template>
