<script setup>
import { computed } from 'vue';
import { ArrowLeftRight, BookmarkPlus, Trash2 } from 'lucide-vue-next';
import { toast } from '@/lib/toast';
import { BLOCK_LABEL, patchStyle } from '@/lib/site/editor-model';
import Button from '@/components/ui/Button.vue';
import BoxStyleFields from './BoxStyleFields.vue';
import ColorField from './ColorField.vue';
import Group from './Group.vue';
import ItemList from './ItemList.vue';
import JsonField from './JsonField.vue';
import LinkField from './LinkField.vue';
import MediaField from './MediaField.vue';
import NumberField from './NumberField.vue';
import PxField from './PxField.vue';
import RichText from './RichText.vue';
import Row from './Row.vue';
import SelectField from './SelectField.vue';
import SpacingFields from './SpacingFields.vue';
import TableEditor from './TableEditor.vue';
import TextField from './TextField.vue';
import TextStyleFields from './TextStyleFields.vue';
import ToggleField from './ToggleField.vue';

// Settings of the selected block (components/admin/site-pages/inspector.tsx). Every block type gets its own
// form; "Advanced" shows the block's full JSON for anything the form doesn't cover.
const props = defineProps({ block: { type: Object, required: true }, pageImages: { type: Array, default: () => [] }, version: { type: Number, default: 0 }, canSaveSection: Boolean });
const emit = defineEmits(['change', 'saveSection']);
const b = computed(() => props.block);
const set = (patch) => emit('change', { ...b.value, ...patch });
const setS = (patch) => set({ s: patchStyle(b.value.s, patch) });

const COL_PRESETS = [
    { label: '50 / 50', w: [50, 50] },
    { label: '33 / 67', w: [33.333, 66.667] },
    { label: '67 / 33', w: [66.667, 33.333] },
    { label: '25 / 75', w: [25, 75] },
    { label: '75 / 25', w: [75, 25] },
    { label: '33 / 33 / 33', w: [33.333, 33.333, 33.333] },
    { label: '25 × 4', w: [25, 25, 25, 25] },
];
function applyColPreset(cols, w) {
    const out = cols.filter((c) => c.t === 'col');
    if (out.slice(w.length).some((c) => (c.c ?? []).length)) return null;
    return w.map((pct, i) => (out[i] ? { ...out[i], w: pct } : { t: 'col', w: pct, c: [] }));
}
const presetOn = (p) => {
    const cur = (b.value.c ?? []).filter((c) => c.t === 'col').map((c) => Math.round(c.w));
    return cur.length === p.w.length && cur.every((x, i) => Math.abs(x - p.w[i]) <= 1);
};
function preset(p) {
    const next = applyColPreset(b.value.c ?? [], p.w);
    if (next) set({ c: next });
    else toast.error('The columns that would be removed still have content. Delete or move it first.');
}
function onText(html) {
    const one = /^<p>([\s\S]*?)<\/p>$/.exec(html.trim());
    if (b.value.t === 'p' && one && !one[1].includes('</p>')) set({ html: one[1] });
    else emit('change', { ...b.value, t: b.value.t === 'list' ? 'list' : 'rich', html });
}
const onJson = (v) => v && typeof v === 'object' && 't' in v && emit('change', v);
const btnStyle = (it, up, p) => up({ ...it, s: patchStyle(it.s, p) });
const ALIGN3 = [{ value: '', label: 'Default' }, { value: 'left', label: 'Left' }, { value: 'center', label: 'Center' }, { value: 'right', label: 'Right' }];
</script>

<template>
    <div>
        <!-- Heading -->
        <template v-if="b.t === 'h'">
            <Group title="Heading">
                <RichText :key="`h-${version}`" variant="inline" :model-value="b.html" @update:model-value="set({ html: $event })" />
                <div class="grid grid-cols-2 gap-3">
                    <SelectField label="Level" :model-value="String(b.l)" :options="[1, 2, 3, 4, 5, 6].map((n) => ({ value: String(n), label: `H${n}${n === 1 ? ' (page title)' : ''}` }))" @update:model-value="set({ l: Number($event ?? 2) })" />
                    <TextField label="Anchor id" :maxlength="100" :model-value="b.id" placeholder="section-name" hint="For #links to this heading" mono @update:model-value="set({ id: $event || undefined })" />
                </div>
                <LinkField :model-value="b.href" hint="Makes the whole heading a link." @update:model-value="set({ href: $event || undefined })" />
            </Group>
        </template>

        <!-- Text -->
        <template v-else-if="b.t === 'p' || b.t === 'list' || b.t === 'rich'">
            <Group :title="b.t === 'list' ? 'List' : 'Text'">
                <RichText :key="`t-${version}`" :model-value="b.t === 'p' ? `<p>${b.html}</p>` : b.html" @update:model-value="onText" />
            </Group>
        </template>

        <!-- Icon list -->
        <template v-else-if="b.t === 'iconlist'">
            <Group title="Items">
                <ItemList :items="b.items ?? []" :make="() => ({ html: 'New item' })" @change="set({ items: $event })">
                    <template #default="{ item, update }">
                        <TextField label="Text" :maxlength="5000" :model-value="item.html" @update:model-value="update({ ...item, html: $event })" />
                        <LinkField :model-value="item.href" @update:model-value="update({ ...item, href: $event || undefined })" />
                    </template>
                </ItemList>
            </Group>
        </template>

        <!-- Image -->
        <template v-else-if="b.t === 'img'">
            <Group title="Image">
                <MediaField :model-value="b.src" :page-images="pageImages" @update:model-value="set({ src: $event })" @size="(w, h) => set({ w, h, dw: Math.min(w, b.dw ?? w) })" />
                <TextField label="Alt text" :model-value="b.alt" placeholder="Describe the picture" hint="Read by screen readers and search engines." @update:model-value="set({ alt: $event })" />
                <TextField label="Caption" :model-value="b.cap" @update:model-value="set({ cap: $event || undefined })" />
            </Group>
            <Group title="Size & layout">
                <ToggleField label="Fill width" hint="As wide as its column or section; height follows the picture." :model-value="!!b.full" @update:model-value="set({ full: $event || undefined })" />
                <ToggleField label="Square crop" hint="Crops to a square at the display width. With a 50% corner radius it becomes a circle." :model-value="!!b.square" @update:model-value="set({ square: $event || undefined })" />
                <div class="grid grid-cols-2 gap-3">
                    <NumberField label="Display width" unit="px" :model-value="b.dw" :hint="b.w ? `Original ${b.w}×${b.h ?? '?'}` : null" @update:model-value="set({ dw: $event })" />
                    <NumberField label="Fixed height" unit="px" :model-value="b.fixedH" hint="Crops to fill" @update:model-value="set({ fixedH: $event })" />
                    <SelectField label="Align" :model-value="b.align" :options="[{ value: '', label: 'Left' }, { value: 'center', label: 'Center' }, { value: 'right', label: 'Right' }]" @update:model-value="set({ align: $event })" />
                    <PxField label="Corner radius" :model-value="b.radius" @update:model-value="set({ radius: $event })" />
                </div>
                <TextField label="Border" :model-value="b.border" placeholder="1px solid #ddd" mono @update:model-value="set({ border: $event || undefined })" />
                <TextField label="Shadow" :model-value="b.shadow" placeholder="0 4px 12px rgba(0,0,0,.2)" mono @update:model-value="set({ shadow: $event || undefined })" />
            </Group>
            <Group title="Link" :default-open="!!b.href">
                <LinkField :model-value="b.href" @update:model-value="set({ href: $event || undefined })" />
                <ToggleField label="Open in a new tab" :model-value="b.target === '_blank'" @update:model-value="set({ target: $event ? '_blank' : undefined })" />
            </Group>
        </template>

        <!-- Video -->
        <template v-else-if="b.t === 'video'">
            <Group title="Video">
                <MediaField kind="video" :model-value="b.src" :page-images="pageImages" @update:model-value="set({ src: $event })" />
                <Row label="Poster image"><MediaField :model-value="b.poster" :page-images="pageImages" compact @update:model-value="set({ poster: $event || undefined })" /></Row>
                <div class="grid grid-cols-2 gap-3">
                    <NumberField label="Player width" unit="px" :model-value="b.dw" @update:model-value="set({ dw: $event })" />
                    <NumberField label="Player height" unit="px" :model-value="b.dh" @update:model-value="set({ dh: $event })" />
                </div>
                <ToggleField label="Autoplay" :model-value="!!b.autoplay" @update:model-value="set({ autoplay: $event })" />
                <ToggleField label="Loop" :model-value="!!b.loop" @update:model-value="set({ loop: $event })" />
                <ToggleField label="Muted" :model-value="b.muted ?? !!b.autoplay" @update:model-value="set({ muted: $event })" />
                <ToggleField label="Show controls" :model-value="b.controls ?? !b.autoplay" @update:model-value="set({ controls: $event })" />
            </Group>
        </template>

        <!-- Embed -->
        <template v-else-if="b.t === 'embed'">
            <Group title="Embed">
                <TextField label="Address" :maxlength="5000" :model-value="b.src" placeholder="https://www.youtube.com/watch?v=…" hint="YouTube / Vimeo links, Google Maps embeds or any https page that allows embedding." mono @update:model-value="set({ src: $event })" />
                <div class="grid grid-cols-2 gap-3">
                    <NumberField label="Width" unit="px" :model-value="b.w" @update:model-value="set({ w: $event })" />
                    <NumberField label="Height" unit="px" :model-value="b.h" @update:model-value="set({ h: $event })" />
                </div>
            </Group>
        </template>

        <!-- Buttons -->
        <template v-else-if="b.t === 'buttons'">
            <Group title="Buttons">
                <SelectField
                    label="Align"
                    :model-value="b.align"
                    :options="[{ value: '', label: 'Like the text around' }, { value: 'flex-start', label: 'Left' }, { value: 'center', label: 'Center' }, { value: 'flex-end', label: 'Right' }]"
                    @update:model-value="set({ align: $event })"
                />
                <ToggleField label="Show as text links" :model-value="!!b.link" @update:model-value="set({ link: $event })" />
                <ItemList :items="b.items ?? []" :make="() => ({ label: 'Button', href: '/' })" @change="set({ items: $event })">
                    <template #default="{ item, update }">
                        <TextField label="Label" :maxlength="200" :model-value="item.label" @update:model-value="update({ ...item, label: $event })" />
                        <LinkField :model-value="item.href" @update:model-value="update({ ...item, href: $event })" />
                        <ToggleField label="Open in a new tab" :model-value="item.target === '_blank'" @update:model-value="update({ ...item, target: $event ? '_blank' : undefined })" />
                        <div class="grid grid-cols-2 gap-3">
                            <ColorField label="Background" :model-value="item.s?.backgroundColor" @update:model-value="btnStyle(item, update, { backgroundColor: $event })" />
                            <ColorField label="Text color" :model-value="item.s?.color" @update:model-value="btnStyle(item, update, { color: $event })" />
                            <PxField label="Font size" :model-value="item.s?.fontSize" @update:model-value="btnStyle(item, update, { fontSize: $event })" />
                            <PxField label="Corner radius" :model-value="item.s?.borderRadius" @update:model-value="btnStyle(item, update, { borderRadius: $event })" />
                        </div>
                        <TextField label="Padding" :model-value="item.s?.padding" placeholder="12px 24px" mono @update:model-value="btnStyle(item, update, { padding: $event || undefined })" />
                        <TextField label="Border" :model-value="item.s?.border" placeholder="2px solid #000" mono @update:model-value="btnStyle(item, update, { border: $event || undefined })" />
                        <Button v-if="item.icon" size="xs" variant="ghost" @click="update({ ...item, icon: undefined })"><Trash2 /> Remove icon</Button>
                    </template>
                </ItemList>
            </Group>
        </template>

        <!-- Divider -->
        <template v-else-if="b.t === 'hr'">
            <Group title="Divider">
                <div class="grid grid-cols-2 gap-3">
                    <ColorField label="Color" :model-value="b.color" @update:model-value="set({ color: $event })" />
                    <NumberField label="Thickness" unit="px" :model-value="b.thick" @update:model-value="set({ thick: $event })" />
                    <NumberField label="Width" unit="%" :min="1" :max="100" :model-value="b.widthPct" @update:model-value="set({ widthPct: $event })" />
                </div>
            </Group>
        </template>

        <Group v-else-if="b.t === 'space'" title="Spacer">
            <NumberField label="Height" unit="px" :model-value="b.h" hint="Shrinks on phones." @update:model-value="set({ h: $event ?? 0 })" />
        </Group>

        <Group v-else-if="b.t === 'code'" title="Code">
            <TextField label="Text" :maxlength="50000" :model-value="b.text" multiline mono @update:model-value="set({ text: $event })" />
        </Group>

        <Group v-else-if="b.t === 'table'" title="Table">
            <TableEditor :rows="b.rows ?? []" @change="set({ rows: $event })" />
        </Group>

        <!-- Gallery / carousel -->
        <Group v-else-if="b.t === 'gallery' || b.t === 'carousel'" :title="b.t === 'gallery' ? 'Gallery' : 'Carousel'">
            <div v-if="b.t === 'gallery'" class="grid grid-cols-2 gap-3">
                <NumberField label="Columns" :min="1" :max="6" :model-value="b.cols" @update:model-value="set({ cols: $event })" />
                <ToggleField label="Search box" :model-value="!!b.search" @update:model-value="set({ search: $event })" />
            </div>
            <ToggleField v-else label="Autoplay" :model-value="!!b.autoplay" @update:model-value="set({ autoplay: $event })" />
            <ItemList :items="b.items ?? []" :make="() => ({ src: '', title: '' })" @change="set({ items: $event })">
                <template #default="{ item, update }">
                    <MediaField :model-value="item.src" :page-images="pageImages" compact @update:model-value="update({ ...item, src: $event })" @size="(w, h) => update({ ...item, w, h })" />
                    <TextField label="Title" :maxlength="200" :model-value="item.title" @update:model-value="update({ ...item, title: $event })" />
                    <TextField label="Alt text" :model-value="item.alt" @update:model-value="update({ ...item, alt: $event })" />
                    <LinkField :model-value="item.href" @update:model-value="update({ ...item, href: $event || undefined })" />
                </template>
            </ItemList>
        </Group>

        <!-- FAQ -->
        <Group v-else-if="b.t === 'faq'" title="Questions">
            <NumberField label="Max width" unit="px" :model-value="b.width" placeholder="840" @update:model-value="set({ width: $event })" />
            <p class="text-[11px] text-muted-foreground">Each answer is made of blocks: open the FAQ in the outline to edit them.</p>
            <ItemList :items="b.items ?? []" :make="() => ({ q: 'New question?', c: [{ t: 'rich', html: '<p>Answer…</p>' }] })" @change="set({ items: $event })">
                <template #default="{ item, update }">
                    <TextField label="Question" :model-value="item.q" @update:model-value="update({ ...item, q: $event })" />
                    <Row label="Picture"><MediaField :model-value="item.img?.src" :page-images="pageImages" compact @update:model-value="update({ ...item, img: $event ? { ...item.img, src: $event } : undefined })" /></Row>
                    <div class="grid grid-cols-2 gap-3">
                        <NumberField label="Question size" unit="px" :model-value="item.qSize" placeholder="25" @update:model-value="update({ ...item, qSize: $event })" />
                        <SelectField label="Answer background" :model-value="item.bg" :options="[{ value: '', label: 'Grey' }, { value: 'poodle', label: 'Poodle' }, { value: 'cat', label: 'Cat' }]" @update:model-value="update({ ...item, bg: $event })" />
                    </div>
                </template>
            </ItemList>
        </Group>

        <!-- Post cards -->
        <Group v-else-if="b.t === 'posts'" title="Post cards">
            <ItemList :items="b.items ?? []" :make="() => ({ title: 'New post', href: '/' })" @change="set({ items: $event })">
                <template #default="{ item, update }">
                    <TextField label="Title" :maxlength="200" :model-value="item.title" @update:model-value="update({ ...item, title: $event })" />
                    <LinkField :model-value="item.href" @update:model-value="update({ ...item, href: $event })" />
                    <MediaField :model-value="item.img?.src" :page-images="pageImages" compact @update:model-value="update({ ...item, img: $event ? { ...item.img, src: $event } : undefined, imgMissing: !$event })" />
                    <TextField label="Category" :maxlength="200" :model-value="item.category" @update:model-value="update({ ...item, category: $event || undefined })" />
                    <TextField label="Date / meta" :model-value="item.meta?.join(' · ')" @update:model-value="update({ ...item, meta: $event ? $event.split(' · ') : undefined })" />
                    <TextField label="Excerpt" :maxlength="5000" :model-value="item.excerpt" multiline @update:model-value="update({ ...item, excerpt: $event || undefined })" />
                </template>
            </ItemList>
        </Group>

        <!-- Icon -->
        <Group v-else-if="b.t === 'icon'" title="Icon">
            <div class="grid grid-cols-2 gap-3">
                <ColorField label="Color" :model-value="b.color" @update:model-value="set({ color: $event })" />
                <NumberField label="Size" unit="px" :model-value="b.size" @update:model-value="set({ size: $event })" />
                <SelectField label="Align" :model-value="b.align" :options="[{ value: '', label: 'Center' }, { value: 'left', label: 'Left' }, { value: 'right', label: 'Right' }]" @update:model-value="set({ align: $event })" />
                <NumberField label="Space below" unit="px" :model-value="b.mb" @update:model-value="set({ mb: $event })" />
            </div>
            <LinkField :model-value="b.href" @update:model-value="set({ href: $event || undefined })" />
            <TextField label="SVG code" :maxlength="50000" :model-value="b.svg" multiline mono @update:model-value="set({ svg: $event })" />
        </Group>

        <!-- Widget -->
        <Group v-else-if="b.t === 'widget'" title="Form / widget">
            <SelectField
                label="Kind"
                :model-value="b.kind"
                :options="[{ value: 'contact', label: 'Contact (links to the contact page)' }, { value: 'form', label: 'Form' }, { value: 'shop', label: 'Shop' }, { value: 'cart', label: 'Cart' }]"
                @update:model-value="set({ kind: $event ?? 'contact' })"
            />
            <TextField label="Form action" :maxlength="2048" :model-value="b.action" hint='"/jokes" shows the working joke submission form.' mono @update:model-value="set({ action: $event || undefined })" />
        </Group>

        <!-- Section -->
        <template v-else-if="b.t === 'section'">
            <Group title="Section">
                <Button v-if="canSaveSection" size="xs" variant="outline" @click="emit('saveSection')"><BookmarkPlus /> Save as reusable section</Button>
                <TextField label="Name in the outline" :maxlength="60" :model-value="b.label" placeholder="Section" hint="Only shown here in the editor." @update:model-value="set({ label: $event || undefined })" />
                <SelectField
                    label="Scroll effect"
                    :model-value="b.fx"
                    :options="[
                        { value: '', label: 'Theme default' },
                        { value: 'fade-up', label: 'Fade up' },
                        { value: 'zoom', label: 'Zoom in' },
                        { value: 'slide', label: 'Slide in from the sides' },
                        { value: 'slides', label: 'Slides with scroll (columns slide sideways)' },
                        { value: 'none', label: 'No animation' },
                    ]"
                    :hint="
                        b.fx === 'slides'
                            ? 'Each column of the first Columns block becomes a full-screen slide that moves sideways while visitors scroll down (swipe cards on phones). Plays on the website, not in this preview.'
                            : 'How this section appears while scrolling. Turn animations on or off for the whole site under Header & footer › Theme & animations.'
                    "
                    @update:model-value="set({ fx: $event === 'auto' ? undefined : $event })"
                />
                <SelectField
                    label="Content width"
                    :model-value="b.inner ?? (b.boxed ? 'boxed' : 'full')"
                    :options="[
                        { value: 'boxed', label: 'Boxed (1232px)' },
                        { value: 'narrow', label: 'Narrow (800px, for reading)' },
                        { value: 'full', label: 'Full width' },
                        { value: 'edge', label: 'Edge to edge (no side padding)' },
                    ]"
                    @update:model-value="set({ inner: $event === 'narrow' || $event === 'edge' ? $event : undefined, boxed: $event === 'boxed' })"
                />
                <div class="grid grid-cols-2 gap-3">
                    <NumberField label="Min height" unit="px" :min="0" :max="2000" :model-value="b.minH" hint="Shrinks on phones" @update:model-value="set({ minH: $event || undefined })" />
                    <SelectField label="Content position" :model-value="b.vAlign" :options="[{ value: '', label: 'Top (default)' }, { value: 'center', label: 'Middle' }, { value: 'end', label: 'Bottom' }]" @update:model-value="set({ vAlign: $event })" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <SelectField label="Text align" :model-value="b.align" :options="ALIGN3" @update:model-value="set({ align: $event })" />
                    <NumberField label="Pull up" unit="px" :model-value="b.pull" hint="Negative = overlap the section above" @update:model-value="set({ pull: $event })" />
                </div>
            </Group>
            <Group title="Background & box"><BoxStyleFields :s="b.s" overlay :page-images="pageImages" @set="setS" /></Group>
        </template>

        <!-- Row -->
        <template v-else-if="b.t === 'row'">
            <Group title="Columns">
                <div class="grid grid-cols-2 gap-3">
                    <SelectField label="Horizontal" :model-value="b.justify" :options="[{ value: '', label: 'Start' }, { value: 'center', label: 'Center' }, { value: 'flex-end', label: 'End' }, { value: 'space-between', label: 'Space between' }]" @update:model-value="set({ justify: $event })" />
                    <SelectField label="Vertical" :model-value="b.items" :options="[{ value: '', label: 'Stretch' }, { value: 'flex-start', label: 'Top' }, { value: 'center', label: 'Middle' }, { value: 'flex-end', label: 'Bottom' }]" @update:model-value="set({ items: $event })" />
                </div>
                <Row label="Column widths">
                    <div class="flex flex-wrap gap-1.5">
                        <Button v-for="p in COL_PRESETS" :key="p.label" size="xs" :variant="presetOn(p) ? 'soft' : 'outline'" @click="preset(p)">{{ p.label }}</Button>
                    </div>
                </Row>
                <div class="flex flex-wrap gap-1.5">
                    <Button size="xs" variant="outline" @click="set({ c: (b.c ?? []).map((c) => (c.t === 'col' ? { ...c, w: Math.round((100 / b.c.length) * 1000) / 1000 } : c)) })">Make columns equal width</Button>
                    <Button size="xs" variant="outline" :disabled="(b.c ?? []).length < 2" @click="set({ c: [...b.c].reverse() })"><ArrowLeftRight /> Swap sides</Button>
                </div>
                <NumberField label="Space between columns" unit="px" :min="0" :max="200" :model-value="b.colGap" placeholder="0" @update:model-value="set({ colGap: $event || undefined })" />
                <ToggleField label="Reverse order on phones" hint="When the columns stack, the last one shows first (e.g. the picture above its text)." :model-value="!!b.reverseMobile" @update:model-value="set({ reverseMobile: $event || undefined })" />
            </Group>
            <Group title="Background & box" :default-open="false"><BoxStyleFields :s="b.s" :page-images="pageImages" @set="setS" /></Group>
        </template>

        <!-- Column -->
        <template v-else-if="b.t === 'col'">
            <Group title="Column">
                <div class="grid grid-cols-2 gap-3">
                    <NumberField label="Width" unit="%" :min="5" :max="100" :model-value="b.w" hint="On desktop; columns stack on phones." @update:model-value="set({ w: $event ?? 50 })" />
                    <NumberField label="Inner padding" unit="px" :model-value="b.pad" placeholder="12" @update:model-value="set({ pad: $event })" />
                    <SelectField label="Text align" :model-value="b.align" :options="ALIGN3" @update:model-value="set({ align: $event })" />
                    <SelectField label="Vertical" :model-value="b.v" :options="[{ value: '', label: 'Top' }, { value: 'center', label: 'Middle' }, { value: 'end', label: 'Bottom' }]" @update:model-value="set({ v: $event })" />
                </div>
            </Group>
            <Group title="Background & box" :default-open="false"><BoxStyleFields :s="b.s" :page-images="pageImages" @set="setS" /></Group>
        </template>

        <!-- Text style + spacing for text-like blocks -->
        <Group v-if="['h', 'p', 'list', 'rich', 'iconlist'].includes(b.t)" title="Text style" :default-open="false"><TextStyleFields :s="b.s" @set="setS" /></Group>
        <Group v-if="['h', 'p', 'list', 'rich', 'iconlist', 'img', 'video', 'embed', 'buttons', 'hr'].includes(b.t)" title="Spacing" :default-open="false"><SpacingFields :m="b.m" @set="set({ m: $event })" /></Group>

        <Group title="Visibility" :default-open="!!b.hide">
            <SelectField
                label="Show on"
                :model-value="b.hide"
                :options="[{ value: '', label: 'All screens' }, { value: 'mobile', label: 'Tablet & desktop only (hide on phones)' }, { value: 'desktop', label: 'Phones only (hide on tablet & desktop)' }]"
                hint="Phones = screens under 768px. The preview keeps hidden blocks visible, dimmed, so you can still edit them."
                @update:model-value="set({ hide: $event })"
            />
        </Group>
        <Group :title="`Advanced: all ${(BLOCK_LABEL[b.t] ?? b.t).toLowerCase()} settings (JSON)`" :default-open="false">
            <JsonField :key="`json-${version}`" :value="b" @change="onJson" />
        </Group>
    </div>
</template>
