<script setup>
import { ref, watch } from 'vue';
import { Loader2, Trash2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtAgo } from '@/lib/format';
import { toast } from '@/lib/toast';
import { blockSummary, isContainer } from '@/lib/site/editor-model';
import { LAYOUT_GROUPS, SECTION_LAYOUTS } from '@/lib/site/layouts';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';
import Segmented from '@/components/data/Segmented.vue';
import LayoutThumb from './LayoutThumb.vue';

// "Add section" library (components/admin/site-pages/layout-picker.tsx): ready-made layouts and the admins'
// own saved sections ("My sections", stored on the server so every admin sees them).
const open = defineModel('open', { type: Boolean, default: false });
const emit = defineEmits(['pick']);
const tab = ref('layouts');
const templates = ref(null);
const tState = ref('idle');
const deleting = ref(false);
async function loadTemplates() {
    tState.value = 'pending';
    try {
        templates.value = await api.get('/site/admin/templates');
        tState.value = 'ok';
    } catch {
        tState.value = 'error';
    }
}
watch([open, tab], () => open.value && tab.value === 'mine' && loadTemplates());
const pick = (b) => {
    emit('pick', structuredClone(JSON.parse(JSON.stringify(b))));
    open.value = false;
};
async function remove(t) {
    if (!(await confirmAction({ title: `Delete “${t.name}”?`, description: 'It is removed from My sections for every admin. Pages that already use it keep their copy.', confirmLabel: 'Delete', tone: 'danger' }))) return;
    deleting.value = true;
    try {
        const r = await api.delete(`/site/admin/templates/${encodeURIComponent(t.id)}`);
        toast.success(r.message);
        await loadTemplates();
    } catch (e) {
        toast.error(e.message);
    } finally {
        deleting.value = false;
    }
}
function thumbOf(block) {
    const kind = (b) => {
        switch (b.t) {
            case 'h': return 'head';
            case 'rich': case 'p': case 'list': case 'iconlist': case 'table': return 'text';
            case 'img': case 'gallery': case 'carousel': return 'img';
            case 'video': return 'video';
            case 'embed': return 'play';
            case 'buttons': return 'btn';
            case 'hr': return 'line';
            case 'faq': return 'faq';
            case 'space': return 'space';
            default: return isContainer(b) ? 'text' : null;
        }
    };
    const rows = [];
    const list = isContainer(block) ? (block.c ?? []) : [block];
    for (const b of list.slice(0, 5)) {
        if (b.t === 'row') {
            rows.push(
                (b.c ?? []).slice(0, 4).map((c) => {
                    const ks = (isContainer(c) ? (c.c ?? []) : [c]).map(kind);
                    return { k: ks.includes('img') ? (ks.includes('text') || ks.includes('head') ? 'card' : 'img') : ks.includes('video') ? 'video' : 'text', w: c.t === 'col' ? c.w : 1 };
                }),
            );
        } else {
            const k = kind(b);
            if (k) rows.push([{ k }]);
        }
    }
    const s = block.t === 'section' ? block.s : undefined;
    return { rows: rows.length ? rows : [[{ k: 'text' }]], bg: s?.backgroundImage ? 'photo' : s?.backgroundColor ? 'tint' : 'plain' };
}
</script>

<template>
    <Modal v-model:open="open" title="Add a section" description="Pick a layout; you can change every text, picture and setting afterwards." class="sm:max-w-5xl">
        <div class="space-y-5 pb-2">
            <Segmented v-model="tab" :options="[{ value: 'layouts', label: 'Layouts' }, { value: 'mine', label: 'My sections' }]" />
            <template v-if="tab === 'layouts'">
                <section v-for="g in LAYOUT_GROUPS" :key="g">
                    <h3 class="mb-2 text-[12px] font-semibold tracking-wide text-muted-foreground uppercase">{{ g }}</h3>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                        <button
                            v-for="l in SECTION_LAYOUTS.filter((x) => x.group === g)"
                            :key="l.id"
                            type="button"
                            class="group rounded-xl border bg-card p-2 text-left transition-colors hover:border-primary/60 hover:bg-primary/5 focus-visible:border-primary focus-visible:outline-none"
                            @click="pick(l.build())"
                        >
                            <LayoutThumb :thumb="l.thumb" />
                            <span class="mt-2 block px-0.5 text-[13px] font-medium">{{ l.name }}</span>
                            <span class="block px-0.5 text-[11px] leading-snug text-muted-foreground">{{ l.hint }}</span>
                        </button>
                    </div>
                </section>
            </template>
            <div v-else-if="tState === 'pending' || tState === 'idle'" class="grid h-40 place-items-center text-muted-foreground"><Loader2 class="size-5 animate-spin" /></div>
            <div v-else-if="tState === 'error'" class="py-10 text-center text-sm">
                <p>Your saved sections couldn't be loaded.</p>
                <Button class="mt-3" size="sm" variant="outline" @click="loadTemplates">Try again</Button>
            </div>
            <p v-else-if="!templates?.length" class="py-10 text-center text-sm text-muted-foreground">
                No saved sections yet. Select a section on a page and use <span class="font-medium text-foreground">Save as reusable section</span> in its settings.
            </p>
            <div v-else class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                <div v-for="t in templates" :key="t.id" class="group relative rounded-xl border bg-card p-2 transition-colors hover:border-primary/60 hover:bg-primary/5">
                    <button type="button" class="block w-full text-left focus-visible:outline-none" @click="pick(t.block)">
                        <LayoutThumb :thumb="thumbOf(t.block)" />
                        <span class="mt-2 block truncate px-0.5 pr-7 text-[13px] font-medium">{{ t.name }}</span>
                        <span class="block truncate px-0.5 text-[11px] text-muted-foreground">{{ fmtAgo(t.createdAt) }} · {{ blockSummary(t.block) }}</span>
                    </button>
                    <Button size="icon-xs" variant="ghost" :aria-label="`Delete “${t.name}”`" class="absolute right-1.5 bottom-1.5 hover:text-danger" :disabled="deleting" @click="remove(t)"><Trash2 /></Button>
                </div>
            </div>
        </div>
    </Modal>
</template>
