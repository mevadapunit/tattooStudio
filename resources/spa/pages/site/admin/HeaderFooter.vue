<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { onBeforeRouteLeave, useRouter } from 'vue-router';
import { ArrowLeft, CornerDownRight, ExternalLink, Loader2, Paintbrush, RotateCcw, Save, Undo2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtAgo } from '@/lib/format';
import { toast } from '@/lib/toast';
import { cn } from '@/lib/utils';
import { CONTACT_ICONS, CONTACT_ICON_LABEL, DEFAULT_CHROME, SOCIAL_LABEL, SOCIAL_PLATFORMS, resolveChrome } from '@/lib/site/chrome';
import { LINKS_LIST } from '@/lib/site/editor-model';
import { FONT_FAMILY, loadSiteFonts } from '@/lib/site/fonts';
import { loadChrome, MSG } from '@/lib/site/store';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import Tooltip from '@/components/ui/Tooltip.vue';
import Segmented from '@/components/data/Segmented.vue';
import ChromeIcon from '@/components/site/ChromeIcon.vue';
import ChromeLinkFields from '@/components/site/admin/ChromeLinkFields.vue';
import ChromeListEditor from '@/components/site/admin/ChromeListEditor.vue';
import ColorField from '@/components/site/admin/ColorField.vue';
import Group from '@/components/site/admin/Group.vue';
import MediaField from '@/components/site/admin/MediaField.vue';
import MenuEditor from '@/components/site/admin/MenuEditor.vue';
import NumberField from '@/components/site/admin/NumberField.vue';
import PreviewFrame from '@/components/site/admin/PreviewFrame.vue';
import Row from '@/components/site/admin/Row.vue';
import SelectField from '@/components/site/admin/SelectField.vue';
import TextField from '@/components/site/admin/TextField.vue';
import ToggleField from '@/components/site/admin/ToggleField.vue';
import { newId } from '@/components/site/admin/chrome-edit';
import { FONT_OPTIONS } from '@/components/site/admin/options';

// Admin › Site pages › Header & footer (components/admin/site-pages/header-footer.tsx): the website's top strip,
// logo, menu, menu-bar style, theme and footer. Live preview on the right; nothing reaches the website until
// "Save & publish". A footer in "Custom design" mode is built with the page editor.
const router = useRouter();
loadSiteFonts();
const FONTS = [{ value: '', label: 'Default' }, ...FONT_OPTIONS.filter((f) => f.value)];
const FONT_LABEL = {
    UnifrakturCook: 'Unifraktur Cook (bold blackletter)',
    UnifrakturMaguntia: 'Unifraktur Maguntia (old English)',
    'Pirata One': 'Pirata One (tattoo blackletter)',
    'Grenze Gotisch': 'Grenze Gotisch (modern blackletter)',
    Italiana: 'Italiana (elegant high-contrast)',
    'Cormorant Garamond': 'Cormorant Garamond (classic serif)',
    'Mrs Saint Delafield': 'Mrs Saint Delafield (signature script)',
    'Great Vibes': 'Great Vibes (flowing script)',
    Poppins: 'Poppins (clean geometric)',
};
const fontOpts = (list) => list.map((f) => ({ value: f, label: FONT_LABEL[f] ?? f }));
const BANNER_FONTS = fontOpts(['Ahganirya', 'Biqaby Goku', 'Riday Parcia', 'Scribe Tales', 'Obituary', 'Bayone', 'Alter Bridge', 'Playfair Display', 'Grenze Gotisch', 'Pirata One', 'Chomsky', 'Killigrew', 'Killigrew Stacatto', 'Fraunces', 'UnifrakturCook', 'UnifrakturMaguntia', 'Italiana', 'Yeseva One', 'Abril Fatface']);
const TITLE_FONTS = fontOpts(['Fraunces', 'Chomsky', 'Killigrew', 'Killigrew Stacatto', 'UnifrakturCook', 'Pirata One', 'UnifrakturMaguntia', 'Grenze Gotisch', 'Italiana', 'Yeseva One', 'Abril Fatface']);
const HEADING_FONTS = fontOpts(['Berkahi Blackletter', 'DM Serif Display', 'Cinzel', 'Fraunces', 'Chomsky', 'Killigrew', 'Cormorant Garamond', 'Italiana', 'Playfair Display', 'Pirata One', 'Grenze Gotisch', 'Yeseva One', 'Poppins']);
const BODY_FONTS = fontOpts(['Poppins', 'Manrope', 'Josefin Sans', 'Mulish', 'Urbanist', 'Open Sans', 'Roboto']);
const UI_FONTS = fontOpts(['Manrope', 'Cormorant Garamond', 'Poppins', 'Josefin Sans', 'Mulish', 'Urbanist']);
const ACCENT_FONTS = fontOpts(['Fraunces', 'UnifrakturCook', 'Mrs Saint Delafield', 'Great Vibes']);
const THEME_PRESETS = [
    { id: 'original', name: 'Original', sample: 'Yeseva One', sub: 'The tattoome.net fonts: clean and easy to read', fonts: {} },
    { id: 'editorial', name: 'Editorial', sample: 'Fraunces', sub: 'Blackletter headings, clean text, gold italic accents', fonts: { titleFont: 'Fraunces', headingFont: 'Berkahi Blackletter', bodyFont: 'Manrope', uiFont: 'Manrope', accentFont: 'Fraunces' } },
    { id: 'studio', name: 'Studio', sample: 'Cormorant Garamond', sub: 'Blackletter titles, elegant serif, script accents', fonts: { titleFont: 'UnifrakturCook', headingFont: 'Cormorant Garamond', bodyFont: 'Poppins', uiFont: 'Cormorant Garamond', accentFont: 'Mrs Saint Delafield' } },
    { id: 'gothic', name: 'Gothic', sample: 'Pirata One', sub: 'Tattoo blackletter headings, clean text', fonts: { titleFont: 'Pirata One', headingFont: 'Pirata One', bodyFont: 'Manrope', uiFont: 'Manrope', accentFont: 'Great Vibes' } },
];
const DESIGNS = [
    { id: 'noir', name: 'Noir', sub: 'Dark studio look, gold accents', bg: '#0c0b0a', fg: '#efe8dc', acc: '#c9a24b' },
    { id: 'bone', name: 'Bone', sub: 'Warm paper, ink black, oxblood', bg: '#f2ece2', fg: '#181513', acc: '#9e2a2b' },
    { id: 'classic', name: 'Classic', sub: 'The white tattoome.net layout', bg: '#ffffff', fg: '#3f3f3f', acc: '#2f7cff' },
];
const TABS = [['menu', 'Menu'], ['header', 'Logo & header'], ['topbar', 'Top bar & social'], ['footer', 'Footer'], ['theme', 'Theme & animations']];
const DEVICES = [{ value: 'desktop', label: 'Desktop' }, { value: 'tablet', label: 'Tablet' }, { value: 'phone', label: 'Phone' }];
const clone = (v) => JSON.parse(JSON.stringify(v));

const state = ref('loading');
const base = ref(null);
const saved = ref(null);
const draft = ref(null);
const tab = ref('menu');
const device = ref('desktop');
const mobilePane = ref('edit');
const saving = ref(false);
const links = ref([]);
const dirty = computed(() => !!draft.value && JSON.stringify(draft.value) !== JSON.stringify(saved.value));

async function load() {
    state.value = 'loading';
    try {
        const d = await api.get('/site/admin/chrome');
        base.value = d;
        saved.value = clone(resolveChrome(d.chrome));
        draft.value = clone(saved.value);
        state.value = 'ready';
    } catch {
        state.value = 'error';
    }
}
const warn = (e) => dirty.value && e.preventDefault();
onMounted(() => {
    load();
    api.get('/site/admin/pages/links').then((l) => (links.value = l)).catch(() => {});
    window.addEventListener('beforeunload', warn);
});
onBeforeUnmount(() => window.removeEventListener('beforeunload', warn));
let leaving = false;
onBeforeRouteLeave(async () => {
    if (!dirty.value || leaving) return true;
    return await confirmAction({ title: 'Leave without saving?', description: 'Your header & footer changes will be lost.', confirmLabel: 'Leave', tone: 'danger' });
});

const h = computed(() => draft.value.header);
const f = computed(() => draft.value.footer);
const t = computed(() => draft.value.topBar);
const th = computed(() => draft.value.theme);
const setHeader = (p) => (draft.value = { ...draft.value, header: { ...draft.value.header, ...p } });
const setTop = (p) => (draft.value = { ...draft.value, topBar: { ...draft.value.topBar, ...p } });
const setFooter = (p) => (draft.value = { ...draft.value, footer: { ...draft.value.footer, ...p } });
const setTheme = (p) => (draft.value = { ...draft.value, theme: { ...draft.value.theme, ...p } });
const setButton = (p) => setHeader({ button: { ...h.value.button, ...p } });

async function save() {
    saving.value = true;
    try {
        const r = await api.put('/site/admin/chrome', { chrome: draft.value, baseUpdatedAt: base.value.updatedAt });
        saved.value = clone(draft.value);
        base.value = { ...base.value, chrome: draft.value, updatedAt: r.updatedAt };
        loadChrome(true);
        toast.success(r.message);
        return true;
    } catch (e) {
        const first = Object.keys(e.fields ?? {})[0] ?? '';
        if (first) {
            const p = first.split('.');
            tab.value = p[1] === 'header' && p[2] === 'menu' ? 'menu' : p[1] === 'footer' ? 'footer' : p[1] === 'header' ? 'header' : p[1] === 'theme' ? 'theme' : 'topbar';
            mobilePane.value = 'edit';
            const n = p.find((x) => /^\d+$/.test(x));
            toast.error(`${e.message}${n !== undefined && /label|href|text/.test(first) ? ` (${tab.value === 'menu' ? 'menu item' : 'item'} ${Number(n) + 1})` : ''}`);
        } else toast.error(e.message);
        return false;
    } finally {
        saving.value = false;
    }
}
async function discard() {
    if (!(await confirmAction({ title: 'Discard unsaved changes?', description: 'The header & footer go back to their last saved version.', confirmLabel: 'Discard', tone: 'danger' }))) return;
    draft.value = clone(saved.value);
}
async function resetAll() {
    if (
        !(await confirmAction({
            title: 'Reset to the original design?',
            description: 'The menu, top bar, header style and footer go back to the original tattoome.net design on the website right away. A custom footer design is kept for later.',
            confirmLabel: 'Reset',
            tone: 'danger',
        }))
    )
        return;
    try {
        const r = await api.delete('/site/admin/chrome');
        saved.value = clone(DEFAULT_CHROME);
        draft.value = clone(DEFAULT_CHROME);
        base.value = { ...base.value, chrome: null, updatedAt: null };
        loadChrome(true);
        toast.success(r.message);
    } catch (e) {
        toast.error(e.message);
    }
}
const esc = (v) => String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const linkList = (items) => items.map((l) => `<p><a href="${esc(l.href)}">${esc(l.label)}</a></p>`).join('');
/** First version of a custom footer: four columns made from the current settings. */
function footerStarter(c) {
    const hs = { fontSize: '18px', fontWeight: '700', color: '#0d0d0d' };
    const top = c.header.menu.filter((m) => m.href && !/login|sign-in/i.test(m.label));
    const subs = c.header.menu.flatMap((m) => m.children).filter((m) => m.href);
    const contact = c.topBar.items.map((i) => `<p>${esc(i.text)}</p>`).join('');
    const pad = { paddingTop: '10px', paddingBottom: '10px', paddingLeft: '15px', paddingRight: '15px' };
    const col = (w, title, html) => ({ t: 'col', w, s: pad, c: [{ t: 'h', l: 4, html: esc(title), s: hs }, { t: 'rich', html }] });
    return [
        {
            t: 'section',
            label: 'Footer',
            inner: 'boxed',
            s: { paddingTop: '50px', paddingBottom: '20px' },
            c: [
                {
                    t: 'row',
                    colGap: 30,
                    c: [
                        { t: 'col', w: 34, s: pad, c: [{ t: 'h', l: 3, html: esc(c.header.logoText || 'TattooMe'), s: { fontSize: '24px', fontWeight: '600', color: '#0d0d0d' } }, { t: 'p', html: esc(c.footer.tagline || 'The tattoo community for artists and clients: discover work, request quotes and book with confidence.') }] },
                        col(22, 'Explore', linkList(top.slice(0, 6))),
                        col(22, 'More', linkList(subs.slice(0, 6))),
                        col(22, 'Contact', contact || '<p>Add your contact details</p>'),
                    ],
                },
            ],
        },
    ];
}
async function designFooter() {
    if (dirty.value) {
        const ok = await confirmAction({ title: 'Save your changes first?', description: 'Your header & footer changes are saved and published, then the footer designer opens.', confirmLabel: 'Save and continue' });
        if (!ok || !(await save())) return;
    }
    try {
        const id = base.value.footerPage?.id ?? (await api.post('/site/admin/chrome/footer-page', { blocks: footerStarter(draft.value) })).id;
        leaving = true;
        router.push(`/admin/site-pages/${id}`);
    } catch (e) {
        toast.error(e.message);
    }
}
async function goBack() {
    if (dirty.value && !(await confirmAction({ title: 'Leave without saving?', description: 'Your header & footer changes will be lost.', confirmLabel: 'Leave', tone: 'danger' }))) return;
    leaving = true;
    router.push('/admin/site-pages');
}
const payload = computed(() => ({ chrome: draft.value }));
const pickPreset = (p) => setTheme(p.id === 'original' ? { preset: 'original' } : { preset: p.id, ...p.fonts });
</script>

<template>
    <div v-if="state === 'loading'" class="grid h-[70vh] place-items-center text-muted-foreground"><Loader2 class="size-6 animate-spin" /></div>
    <div v-else-if="state === 'error'" class="py-20 text-center">
        <p class="font-semibold">The header &amp; footer settings couldn't be loaded.</p>
        <Button class="mt-4" variant="outline" @click="load">Try again</Button>
    </div>
    <div v-else class="flex h-[calc(100dvh-56px-60px)] min-h-[480px] flex-col gap-3 overflow-hidden p-3 sm:p-4 lg:h-[calc(100dvh-56px)] lg:p-5">
        <datalist :id="LINKS_LIST"><option v-for="l in links" :key="l.path" :value="l.path">{{ l.title }}</option></datalist>

        <div class="flex shrink-0 flex-wrap items-center gap-2 rounded-xl border bg-card px-3 py-2 shadow-xs sm:px-4">
            <Button variant="ghost" size="icon-sm" aria-label="Back to site pages" @click="goBack"><ArrowLeft /></Button>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <h1 class="truncate text-[15px] font-semibold">Header &amp; footer</h1>
                    <Badge v-if="!base.chrome" tone="neutral">Original design</Badge>
                    <Badge v-if="dirty" tone="accent">Unsaved</Badge>
                </div>
                <p class="truncate text-[11px] text-muted-foreground">On every public page{{ base.updatedAt ? ` · saved ${fmtAgo(base.updatedAt)}` : '' }}</p>
            </div>
            <Segmented v-model="device" :options="DEVICES" class="hidden md:inline-flex" />
            <Tooltip content="Open the website"><Button variant="ghost" size="icon-sm" aria-label="Open the website" href="/" target="_blank" rel="noopener noreferrer"><ExternalLink /></Button></Tooltip>
            <Button v-if="base.chrome !== null" variant="ghost" size="sm" @click="resetAll"><Undo2 /> Reset to original</Button>
            <Button v-if="dirty" variant="ghost" size="sm" @click="discard"><RotateCcw /> Discard</Button>
            <Button size="sm" :disabled="saving || !dirty" @click="save"><Loader2 v-if="saving" class="animate-spin" /><Save v-else /> Save &amp; publish</Button>
        </div>

        <div class="flex shrink-0 items-center gap-2 rounded-xl border bg-card px-3 py-1.5 md:hidden">
            <Segmented v-model="mobilePane" :options="[{ value: 'edit', label: 'Edit' }, { value: 'preview', label: 'Preview' }]" />
        </div>

        <div class="flex min-h-0 flex-1 gap-3">
            <aside :class="cn('flex w-full min-w-0 flex-col overflow-hidden rounded-xl border bg-card shadow-xs md:w-[460px] md:shrink-0', mobilePane === 'preview' && 'hidden md:flex')">
                <div class="flex shrink-0 gap-1 overflow-x-auto border-b px-3 py-2">
                    <button
                        v-for="[v, label] in TABS"
                        :key="v"
                        type="button"
                        :class="cn('inline-flex h-8 shrink-0 items-center rounded-md px-3 text-[13px] font-medium transition-colors', tab === v ? 'bg-primary/12 text-primary' : 'text-muted-foreground hover:bg-muted hover:text-foreground')"
                        @click="tab = v"
                    >
                        {{ label }}
                    </button>
                </div>

                <div class="scrollbar-pretty min-h-0 flex-1 overflow-y-auto">
                    <div v-if="tab === 'menu'" class="space-y-3 p-4">
                        <p class="text-[12px] text-muted-foreground">
                            The links in the menu bar, in order. Use <CornerDownRight class="inline size-3" /> to put an item in the dropdown of the one above it. The "Login" item becomes "Dashboard" for signed-in visitors.
                        </p>
                        <MenuEditor :items="h.menu" @change="setHeader({ menu: $event })" />
                    </div>

                    <template v-if="tab === 'header'">
                        <Group title="Logo">
                            <Row label="Logo type"><Segmented :model-value="h.logoType" :options="[{ value: 'text', label: 'Text' }, { value: 'image', label: 'Image' }]" @update:model-value="setHeader({ logoType: $event })" /></Row>
                            <TextField :label="h.logoType === 'image' ? 'Site name (for screen readers and the footer)' : 'Logo text'" :model-value="h.logoText" :maxlength="80" @update:model-value="setHeader({ logoText: $event })" />
                            <template v-if="h.logoType === 'image'">
                                <Row label="Logo image (header)" hint="A white or light transparent PNG / SVG shows best over the dark banner."><MediaField :model-value="h.logoImage" compact @update:model-value="setHeader({ logoImage: $event })" /></Row>
                                <Row label="Logo image (footer)" hint="A dark version for the white footer. Leave empty to use the header logo."><MediaField :model-value="h.footerLogoImage" compact @update:model-value="setHeader({ footerLogoImage: $event })" /></Row>
                                <NumberField label="Logo height" unit="px" :min="16" :max="160" :model-value="h.logoHeight" @update:model-value="setHeader({ logoHeight: $event ?? 40 })" />
                            </template>
                            <div v-else class="grid grid-cols-2 gap-3">
                                <SelectField label="Font" :model-value="h.logoFont" :options="FONTS" @update:model-value="setHeader({ logoFont: $event ?? '' })" />
                                <NumberField label="Size" unit="px" :min="12" :max="64" :model-value="h.logoSize" @update:model-value="setHeader({ logoSize: $event ?? 24 })" />
                                <ColorField label="Colour" :model-value="h.logoColor" @update:model-value="setHeader({ logoColor: $event ?? '' })" />
                            </div>
                        </Group>
                        <Group title="Layout">
                            <Row label="Menu position">
                                <div class="grid grid-cols-3 gap-2">
                                    <button
                                        v-for="[v, label, sub] in [['spread', 'Spread', 'Logo left, links across'], ['right', 'Right', 'Logo left, links right'], ['center', 'Centred', 'Logo above the links']]"
                                        :key="v"
                                        type="button"
                                        :class="cn('rounded-lg border p-2 text-left transition-colors', h.layout === v ? 'border-primary bg-primary/8 ring-1 ring-primary' : 'hover:border-foreground/30')"
                                        @click="setHeader({ layout: v })"
                                    >
                                        <span class="flex h-9 flex-col justify-center rounded bg-neutral-800 px-1.5 text-white">
                                            <span v-if="v === 'center'" class="flex flex-col items-center gap-1">
                                                <span class="h-1.5 w-5 rounded-full bg-current" />
                                                <span class="flex gap-1"><span v-for="k in 3" :key="k" class="h-1 w-3 rounded-full bg-current opacity-60" /></span>
                                            </span>
                                            <span v-else class="flex items-center gap-1">
                                                <span class="h-1.5 w-5 rounded-full bg-current" />
                                                <span :class="cn('flex flex-1 gap-1', v === 'spread' ? 'justify-between pl-2' : 'justify-end')"><span v-for="k in 3" :key="k" class="h-1 w-3 rounded-full bg-current opacity-60" /></span>
                                            </span>
                                        </span>
                                        <span class="mt-1.5 block text-[12px] font-semibold">{{ label }}</span>
                                        <span class="block text-[10.5px] leading-tight text-muted-foreground">{{ sub }}</span>
                                    </button>
                                </div>
                            </Row>
                            <Row label="Background"><Segmented :model-value="h.background" :options="[{ value: 'transparent', label: 'Over the banner' }, { value: 'solid', label: 'Solid colour' }]" @update:model-value="setHeader({ background: $event })" /></Row>
                            <ColorField v-if="h.background === 'solid' || h.sticky" label="Bar colour" :hint="h.background === 'solid' ? null : 'Used when the bar is pinned while scrolling.'" :model-value="h.bgColor" @update:model-value="setHeader({ bgColor: $event ?? '' })" />
                            <ToggleField label="Stay at the top when scrolling" hint="The menu bar follows the visitor down the page." :model-value="h.sticky" @update:model-value="setHeader({ sticky: $event })" />
                        </Group>
                        <Group title="Menu links">
                            <div class="grid grid-cols-2 gap-3">
                                <SelectField label="Font" :model-value="h.fontFamily" :options="FONTS" @update:model-value="setHeader({ fontFamily: $event ?? '' })" />
                                <NumberField label="Size" unit="px" :min="11" :max="24" :model-value="h.fontSize" @update:model-value="setHeader({ fontSize: $event ?? 16 })" />
                                <SelectField label="Weight" :model-value="h.fontWeight" :options="['300', '400', '500', '600', '700', '800'].map((w) => ({ value: w, label: w }))" @update:model-value="setHeader({ fontWeight: $event ?? '400' })" />
                                <span />
                                <ColorField label="Text" :model-value="h.color" @update:model-value="setHeader({ color: $event ?? '' })" />
                                <ColorField label="Hover / current page" :model-value="h.hoverColor" @update:model-value="setHeader({ hoverColor: $event ?? '' })" />
                            </div>
                            <ToggleField label="CAPITAL LETTERS" :model-value="h.uppercase" @update:model-value="setHeader({ uppercase: $event })" />
                            <ToggleField label="Line under hovered / current link" :model-value="h.underline" @update:model-value="setHeader({ underline: $event })" />
                        </Group>
                        <Group title="Dropdowns" :default-open="false">
                            <div class="grid grid-cols-2 gap-3">
                                <ColorField label="Background" :model-value="h.dropBg" @update:model-value="setHeader({ dropBg: $event ?? '' })" />
                                <ColorField label="Text" :model-value="h.dropColor" @update:model-value="setHeader({ dropColor: $event ?? '' })" />
                                <ColorField label="Hover background" :model-value="h.dropHoverBg" @update:model-value="setHeader({ dropHoverBg: $event ?? '' })" />
                                <ColorField label="Hover text" :model-value="h.dropHoverColor" @update:model-value="setHeader({ dropHoverColor: $event ?? '' })" />
                            </div>
                        </Group>
                        <Group title="Button in the menu bar" :default-open="h.button.show">
                            <ToggleField label="Show a button" hint="A highlighted link at the end of the menu, e.g. “Book now”." :model-value="h.button.show" @update:model-value="setButton({ show: $event })" />
                            <template v-if="h.button.show">
                                <TextField label="Button text" :model-value="h.button.label" :maxlength="40" @update:model-value="setButton({ label: $event })" />
                                <TextField label="Link" :model-value="h.button.href" :list="LINKS_LIST" mono placeholder="/artist-locator" @update:model-value="setButton({ href: $event })" />
                                <div class="grid grid-cols-2 gap-3">
                                    <ColorField label="Button colour" :model-value="h.button.bg" @update:model-value="setButton({ bg: $event ?? '' })" />
                                    <ColorField label="Text colour" :model-value="h.button.color" @update:model-value="setButton({ color: $event ?? '' })" />
                                </div>
                                <ToggleField label="Open in a new tab" :model-value="h.button.newTab" @update:model-value="setButton({ newTab: $event })" />
                            </template>
                        </Group>
                    </template>

                    <template v-if="tab === 'topbar'">
                        <Group title="Top bar">
                            <ToggleField label="Show the top bar" hint="The thin strip above the menu with your address, phone and email." :model-value="t.show" @update:model-value="setTop({ show: $event })" />
                            <template v-if="t.show">
                                <ToggleField label="Show on phones too" :model-value="t.showOnPhones" @update:model-value="setTop({ showOnPhones: $event })" />
                                <ToggleField label="Show social icons in it" :model-value="t.showSocial" @update:model-value="setTop({ showSocial: $event })" />
                                <div class="grid grid-cols-2 gap-3">
                                    <ColorField label="Background" :model-value="t.bg" @update:model-value="setTop({ bg: $event ?? '' })" />
                                    <ColorField label="Text" :model-value="t.color" @update:model-value="setTop({ color: $event ?? '' })" />
                                </div>
                            </template>
                        </Group>
                        <Group title="Contact details">
                            <p class="text-[11px] text-muted-foreground">Leave the link empty: phone numbers call, emails open the mail app, addresses open the map.</p>
                            <ChromeListEditor :items="t.items" :max="8" add-label="Add a detail" noun="detail" :make="() => ({ id: newId(), icon: 'none', text: '', href: '' })" @change="setTop({ items: $event })">
                                <template #default="{ item, set }">
                                    <div class="grid gap-2">
                                        <div class="flex gap-2">
                                            <NativeSelect aria-label="Icon" :model-value="item.icon" class="h-8 w-32 shrink-0 text-sm sm:h-8" @update:model-value="set({ icon: $event })">
                                                <option v-for="i in CONTACT_ICONS" :key="i" :value="i">{{ CONTACT_ICON_LABEL[i] }}</option>
                                            </NativeSelect>
                                            <Input aria-label="Text" :model-value="item.text" maxlength="120" placeholder="951-415-5054" class="h-8 text-sm sm:h-8" @update:model-value="set({ text: $event })" />
                                        </div>
                                        <Input aria-label="Link (optional)" :model-value="item.href" maxlength="500" :list="LINKS_LIST" placeholder="Link (optional)" class="h-8 font-mono text-xs sm:h-8" @update:model-value="set({ href: $event })" />
                                    </div>
                                </template>
                            </ChromeListEditor>
                        </Group>
                        <Group title="Social links">
                            <p class="text-[11px] text-muted-foreground">Shown in the top bar and the footer.</p>
                            <ChromeListEditor :items="draft.social" :max="12" add-label="Add a social link" noun="social link" :make="() => ({ id: newId(), platform: 'instagram', href: '' })" @change="draft = { ...draft, social: $event }">
                                <template #default="{ item, set }">
                                    <div class="flex gap-2">
                                        <span class="grid size-8 shrink-0 place-items-center rounded-md bg-muted text-foreground/80"><ChromeIcon :name="item.platform" class="size-4" /></span>
                                        <NativeSelect aria-label="Platform" :model-value="item.platform" class="h-8 w-32 shrink-0 text-sm sm:h-8" @update:model-value="set({ platform: $event })">
                                            <option v-for="p in SOCIAL_PLATFORMS" :key="p" :value="p">{{ SOCIAL_LABEL[p] }}</option>
                                        </NativeSelect>
                                        <Input aria-label="Link" :model-value="item.href" maxlength="500" placeholder="https://instagram.com/…" class="h-8 font-mono text-xs sm:h-8" @update:model-value="set({ href: $event })" />
                                    </div>
                                </template>
                            </ChromeListEditor>
                        </Group>
                    </template>

                    <template v-if="tab === 'theme'">
                        <Group title="Design">
                            <div class="grid grid-cols-3 gap-2">
                                <button
                                    v-for="d in DESIGNS"
                                    :key="d.id"
                                    type="button"
                                    :class="cn('overflow-hidden rounded-lg border text-left transition-colors', th.design === d.id ? 'border-primary ring-1 ring-primary' : 'hover:border-foreground/30')"
                                    @click="setTheme({ design: d.id })"
                                >
                                    <span class="flex h-14 flex-col justify-end gap-1 p-2" :style="{ background: d.bg }">
                                        <span class="h-1.5 w-10 rounded-full" :style="{ background: d.fg }" />
                                        <span class="h-1.5 w-6 rounded-full" :style="{ background: d.acc }" />
                                    </span>
                                    <span class="block px-2.5 pt-1.5 text-[13px] font-semibold">{{ d.name }}</span>
                                    <span class="block px-2.5 pb-2 text-[10.5px] leading-snug text-muted-foreground">{{ d.sub }}</span>
                                </button>
                            </div>
                            <template v-if="th.design !== 'classic'">
                                <ToggleField label="Gradient section backgrounds" hint="Each section on a diagonal gradient, alternating direction. Off = one flat page colour." :model-value="th.sectionGradient" @update:model-value="setTheme({ sectionGradient: $event })" />
                                <div v-if="th.sectionGradient" class="grid grid-cols-2 gap-3">
                                    <ColorField label="Gradient from" hint="Empty = black (Noir) / paper (Bone)." :model-value="th.gradientFrom" @update:model-value="setTheme({ gradientFrom: $event ?? '' })" />
                                    <ColorField label="Gradient to" hint="Empty = graphite grey (Noir) / sand (Bone)." :model-value="th.gradientTo" @update:model-value="setTheme({ gradientTo: $event ?? '' })" />
                                </div>
                                <ColorField label="Accent colour" hint="Buttons, links and lines. Empty = gold (Noir) or oxblood (Bone)." :model-value="th.accentColor" @update:model-value="setTheme({ accentColor: $event ?? '' })" />
                                <TextField label="Home banner: line above the title" :model-value="th.heroEyebrow" :maxlength="80" @update:model-value="setTheme({ heroEyebrow: $event })" />
                                <div class="grid grid-cols-2 gap-3">
                                    <TextField label="Button 1 text" :model-value="th.cta1Label" :maxlength="40" @update:model-value="setTheme({ cta1Label: $event })" />
                                    <TextField label="Button 1 link" :model-value="th.cta1Href" :list="LINKS_LIST" :maxlength="500" @update:model-value="setTheme({ cta1Href: $event })" />
                                    <TextField label="Button 2 text" :model-value="th.cta2Label" :maxlength="40" @update:model-value="setTheme({ cta2Label: $event })" />
                                    <TextField label="Button 2 link" :model-value="th.cta2Href" :list="LINKS_LIST" :maxlength="500" @update:model-value="setTheme({ cta2Href: $event })" />
                                </div>
                                <TextField label="Band above the footer: title" hint="Shown on every page with the two buttons. Empty = no band." :model-value="th.ctaBandTitle" :maxlength="120" @update:model-value="setTheme({ ctaBandTitle: $event })" />
                                <TextField label="Band above the footer: text" multiline :model-value="th.ctaBandText" :maxlength="240" @update:model-value="setTheme({ ctaBandText: $event })" />
                                <TextField label="Running words in the footer" hint="Separate with commas. Empty = none." multiline :model-value="th.marquee" :maxlength="400" @update:model-value="setTheme({ marquee: $event })" />
                            </template>
                        </Group>
                        <Group title="Look">
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    v-for="p in THEME_PRESETS"
                                    :key="p.id"
                                    type="button"
                                    :class="cn('rounded-lg border p-2.5 text-left transition-colors', th.preset === p.id ? 'border-primary bg-primary/8 ring-1 ring-primary' : 'hover:border-foreground/30')"
                                    @click="pickPreset(p)"
                                >
                                    <span class="block truncate text-[18px] leading-tight" :style="{ fontFamily: FONT_FAMILY[p.sample] }">{{ p.name }}</span>
                                    <span class="mt-1 block text-[10.5px] leading-snug text-muted-foreground">{{ p.sub }}</span>
                                </button>
                            </div>
                            <template v-if="th.preset !== 'original'">
                                <div class="grid grid-cols-2 gap-3">
                                    <SelectField label="Banner titles" :model-value="th.bannerFont" :options="BANNER_FONTS" @update:model-value="setTheme({ bannerFont: $event ?? 'Biqaby Goku' })" />
                                    <SelectField label="Page titles" :model-value="th.titleFont" :options="TITLE_FONTS" @update:model-value="setTheme({ titleFont: $event ?? 'Fraunces' })" />
                                    <SelectField label="Section headings" :model-value="th.headingFont" :options="HEADING_FONTS" @update:model-value="setTheme({ headingFont: $event ?? 'Fraunces' })" />
                                    <SelectField label="Text" :model-value="th.bodyFont" :options="BODY_FONTS" @update:model-value="setTheme({ bodyFont: $event ?? 'Manrope' })" />
                                    <SelectField label="Menus & footer" :model-value="th.uiFont" :options="UI_FONTS" @update:model-value="setTheme({ uiFont: $event ?? 'Manrope' })" />
                                    <SelectField label="Script accents" :model-value="th.accentFont" :options="ACCENT_FONTS" @update:model-value="setTheme({ accentFont: $event ?? 'Fraunces' })" />
                                </div>
                                <div class="space-y-1 rounded-lg border bg-white p-4 text-[#1a1a1a]">
                                    <p class="text-[12px] tracking-[0.12em] text-[#555] uppercase" :style="{ fontFamily: FONT_FAMILY[th.uiFont], fontWeight: 600 }">Ink Lover · Styles · Artists</p>
                                    <p class="text-[34px] leading-tight font-bold" :style="{ fontFamily: FONT_FAMILY[th.titleFont] }">Tattoo Journey</p>
                                    <p class="text-[26px] leading-tight" :style="{ fontFamily: FONT_FAMILY[th.headingFont] }">Find your <span class="text-[1.3em]" :style="{ fontFamily: FONT_FAMILY[th.accentFont] }">artist</span></p>
                                    <p class="text-[14px] leading-relaxed text-[#444]" :style="{ fontFamily: FONT_FAMILY[th.bodyFont] }">Discover work from licensed artists, request quotes and book with confidence.</p>
                                </div>
                                <p class="text-[11px] text-muted-foreground">
                                    Script accents: make a word <em>italic</em> in a heading (page editor) and it shows in the script font. A font picked for one block in the page editor still wins. All fonts here are free for commercial use (Google Fonts, Open Font License).
                                </p>
                            </template>
                        </Group>
                        <Group title="Finish">
                            <Row label="Surface"><Segmented :model-value="th.finish" :options="[{ value: 'matte', label: 'Matte' }, { value: 'paper', label: 'Matte paper' }, { value: 'none', label: 'Smooth' }]" @update:model-value="setTheme({ finish: $event })" /></Row>
                            <NumberField v-if="th.finish !== 'none'" label="Grain strength" hint="1 = barely there, 10 = strong texture. 5 suits most screens." :min="1" :max="10" :step="1" :model-value="th.grain" @update:model-value="setTheme({ grain: Math.min(10, Math.max(1, Math.round($event ?? 5))) })" />
                            <p class="text-[11px] text-muted-foreground">
                                Matte lays a fine grain over every public page, so whites look like soft card, blacks like charcoal ink and photos lose their glare. <em>Matte paper</em> adds a warm printed-paper tone. Visible in the preview.
                            </p>
                        </Group>
                        <Group title="Scroll animations">
                            <ToggleField label="Animate content while scrolling" hint="Text, pictures and columns appear smoothly as visitors scroll down. Off for visitors who ask their device for less motion." :model-value="th.animations" @update:model-value="setTheme({ animations: $event })" />
                            <Row v-if="th.animations" label="Style"><Segmented :model-value="th.animStyle" :options="[{ value: 'fade-up', label: 'Fade up' }, { value: 'zoom', label: 'Zoom' }, { value: 'slide', label: 'Slide in' }]" @update:model-value="setTheme({ animStyle: $event })" /></Row>
                            <ToggleField label="Parallax photos" hint="Banner and section background photos stay still while the page scrolls over them (computers only)." :model-value="th.parallax" @update:model-value="setTheme({ parallax: $event })" />
                            <Alert tone="info">
                                Each section can have its own effect, including <strong>Slides with scroll</strong>: open a page in Site pages, select a section, and choose its <em>Scroll effect</em>. The preview here shows fonts; open the website to see the animations.
                            </Alert>
                        </Group>
                    </template>

                    <template v-if="tab === 'footer'">
                        <Group title="Footer style">
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    v-for="[v, label, sub] in [['standard', 'Standard', 'Logo, links, social icons and copyright, with the options below.'], ['custom', 'Custom design', 'Build it with sections (text, images, columns…) like a page.']]"
                                    :key="v"
                                    type="button"
                                    :class="cn('rounded-lg border p-3 text-left transition-colors', f.mode === v ? 'border-primary bg-primary/8 ring-1 ring-primary' : 'hover:border-foreground/30')"
                                    @click="setFooter({ mode: v })"
                                >
                                    <span class="block text-[13px] font-semibold">{{ label }}</span>
                                    <span class="mt-0.5 block text-[11px] leading-snug text-muted-foreground">{{ sub }}</span>
                                </button>
                            </div>
                            <div v-if="f.mode === 'custom'" class="space-y-2 rounded-lg bg-muted/50 p-3">
                                <p class="text-[12px] text-muted-foreground">
                                    {{
                                        base.footerPage
                                            ? `Your footer design has ${base.footerPage.blockCount} block${base.footerPage.blockCount === 1 ? '' : 's'} (saved ${fmtAgo(base.footerPage.updatedAt)}).`
                                            : 'Start from the original tattoome.net footer and change anything: add sections, columns, images, text and buttons.'
                                    }}
                                </p>
                                <Button size="sm" @click="designFooter"><Paintbrush /> {{ base.footerPage ? 'Edit the footer design' : 'Design the footer' }}</Button>
                                <p v-if="!base.footerPage" class="text-[11px] text-muted-foreground">Until a design is saved, the standard footer keeps showing.</p>
                            </div>
                        </Group>
                        <Group title="Colours">
                            <div class="grid grid-cols-2 gap-3">
                                <ColorField label="Background" :model-value="f.bg" @update:model-value="setFooter({ bg: $event ?? '' })" />
                                <ColorField label="Text" :model-value="f.color" @update:model-value="setFooter({ color: $event ?? '' })" />
                                <ColorField v-if="f.mode === 'standard'" label="Links" :model-value="f.linkColor" @update:model-value="setFooter({ linkColor: $event ?? '' })" />
                            </div>
                        </Group>
                        <template v-if="f.mode === 'standard'">
                            <Group title="Content">
                                <ToggleField label="Show the logo" :model-value="f.showLogo" @update:model-value="setFooter({ showLogo: $event })" />
                                <ToggleField label="Show social icons" :model-value="f.showSocial" @update:model-value="setFooter({ showSocial: $event })" />
                                <TextField label="Short text" multiline :maxlength="300" :model-value="f.tagline" placeholder="Optional: a line about TattooMe" @update:model-value="setFooter({ tagline: $event })" />
                                <TextField label="Copyright line" :maxlength="200" :model-value="f.copyright" hint="{year} becomes the current year and {site} the site name. Leave empty to hide." @update:model-value="setFooter({ copyright: $event })" />
                            </Group>
                            <Group title="Footer links">
                                <Row label="Links to show"><Segmented :model-value="f.links" :options="[{ value: 'main', label: 'Same as menu' }, { value: 'custom', label: 'Own list' }, { value: 'none', label: 'None' }]" @update:model-value="setFooter({ links: $event })" /></Row>
                                <ChromeListEditor v-if="f.links === 'custom'" :items="f.customLinks" :max="30" add-label="Add a link" noun="link" :make="() => ({ id: newId(), label: '', href: '', newTab: false })" @change="setFooter({ customLinks: $event })">
                                    <template #default="{ item, set }"><ChromeLinkFields :item="item" @set="set" /></template>
                                </ChromeListEditor>
                            </Group>
                        </template>
                        <Group title="Always shown">
                            <ToggleField label="Company address" :model-value="f.showAddress" @update:model-value="setFooter({ showAddress: $event })" />
                            <Alert tone="info">The Privacy Policy, Terms, Your Privacy Choices, Deposit Policy and Contact links always stay at the bottom of every page: US privacy laws require them.</Alert>
                        </Group>
                    </template>
                </div>
            </aside>

            <section :class="cn('relative min-h-0 min-w-0 flex-1 overflow-hidden rounded-xl border bg-muted/40 shadow-xs', mobilePane === 'edit' && 'hidden md:block')" aria-label="Live preview">
                <PreviewFrame src="/site-preview" :device="device" :type="MSG.chrome" :payload="payload" />
            </section>
        </div>
    </div>
</template>
