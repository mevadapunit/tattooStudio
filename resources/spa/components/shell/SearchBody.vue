<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { ArrowRight, CalendarDays, Clock, CornerDownLeft, CreditCard, FileText, Images, LogOut, Monitor, Moon, Plus, Search, Sun, UserCog, UserPlus, Users, Wallet } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { icon } from '@/lib/icons';
import { prettySubtitle } from '@/lib/search';
import { useTheme } from '@/lib/theme';
import UserAvatar from '../ui/UserAvatar.vue';
import StatusBadge from '../ui/StatusBadge.vue';

/**
 * Scope chips + grouped suggestions + footer of the global search (SearchBody in
 * tattoome-next command-palette.tsx). The parent's input drives it with move(±1) / enter().
 * Emits `go` with { to, recent? } or { action: 'logout' }.
 */
const props = defineProps({ m: { type: Object, required: true }, compact: Boolean });
const emit = defineEmits(['go']);
const { setTheme } = useTheme();

const GROUP_ICON = { artists: Users, customers: Users, sales: UserCog, requests: UserPlus, subscriptions: CreditCard, appointments: CalendarDays, quotes: FileText, payments: Wallet, artworks: Images };

const sections = computed(() => {
    const m = props.m;
    const out = [];
    for (const g of m.groups) {
        out.push({
            heading: `${g.label} · ${g.items.length}`,
            items: g.items.map((h) => ({ kind: 'hit', key: `${g.type}-${h.id}`, hit: h, type: g.type, run: () => emit('go', { to: h.href, recent: { title: h.title, subtitle: prettySubtitle(h.subtitle), to: h.href, type: g.type } }) })),
        });
    }
    if (!m.searching && m.recent.length) out.push({ heading: 'Recent', items: m.recent.map((r) => ({ kind: 'recent', key: `recent-${r.to}`, r, run: () => emit('go', { to: r.to, recent: r }) })) });
    if (m.creates.length && (m.scope === 'all' || !m.searching))
        out.push({ heading: 'Create', items: m.creates.map((c) => ({ kind: 'create', key: `create-${c.to}`, c, run: () => emit('go', { to: c.to }) })) });
    if (m.pages.length && (m.scope === 'all' || !m.searching))
        out.push({ heading: 'Go to', items: (props.compact && !m.searching ? m.pages.slice(0, 6) : m.pages).map((p) => ({ kind: 'page', key: `page-${p.to}`, p, run: () => emit('go', { to: p.to }) })) });
    if (!m.searching && !props.compact)
        out.push({
            heading: 'Preferences',
            items: [
                ...[
                    ['light', 'Light theme', Sun],
                    ['dark', 'Dark theme', Moon],
                    ['system', 'System theme', Monitor],
                ].map(([t, label, Icon]) => ({ kind: 'pref', key: `theme-${t}`, label, Icon, run: () => (setTheme(t), emit('go', { to: '' })) })),
                { kind: 'pref', key: 'logout', label: 'Sign out', Icon: LogOut, danger: true, run: () => emit('go', { action: 'logout' }) },
            ],
        });
    return out;
});
const flat = computed(() => sections.value.flatMap((s) => s.items));
const active = ref(0);
watch(flat, () => (active.value = 0));
const list = ref(null);
function move(dir) {
    const n = flat.value.length;
    if (!n) return;
    active.value = (active.value + dir + n) % n;
    nextTick(() => list.value?.querySelector('[data-selected="true"]')?.scrollIntoView({ block: 'nearest' }));
}
const enter = () => flat.value[active.value]?.run();
defineExpose({ move, enter });

function parts(text, q) {
    const needle = String(q ?? '').replace(/^#/, '');
    const s = String(text ?? '');
    if (!needle) return [s, '', ''];
    const i = s.toLowerCase().indexOf(needle.toLowerCase());
    return i < 0 ? [s, '', ''] : [s.slice(0, i), s.slice(i, i + needle.length), s.slice(i + needle.length)];
}
const itemCls = (it) =>
    cn(
        'group flex min-h-11 w-full cursor-pointer select-none items-center gap-3 rounded-lg px-2.5 py-1.5 text-left text-sm outline-none data-[selected=true]:bg-muted [&_.go]:opacity-0 data-[selected=true]:[&_.go]:opacity-100',
        it.danger && 'text-danger',
    );
const idx = (it) => flat.value.indexOf(it);
</script>

<template>
    <div v-if="m.scopes.length > 1" class="scrollbar-none flex gap-1 overflow-x-auto border-b px-3 py-2">
        <button
            v-for="s in m.scopes"
            :key="s.key"
            type="button"
            :class="cn('h-7 shrink-0 rounded-full px-3 text-[13px] font-medium transition-colors', m.scope === s.key ? 'bg-ink text-ink-foreground' : 'text-muted-foreground hover:bg-muted hover:text-foreground')"
            @mousedown.prevent
            @click="m.scope = s.key"
        >
            {{ s.label }}
        </button>
    </div>

    <div ref="list" role="listbox" class="min-h-0 flex-1 space-y-1 overflow-y-auto overscroll-contain px-2 pb-2">
        <div v-if="m.noHits" class="flex flex-col items-center py-12 text-center">
            <div class="mb-3 grid size-11 place-items-center rounded-xl bg-muted text-muted-foreground"><Search class="size-5" /></div>
            <p class="text-sm font-medium">No results for “{{ m.term }}”</p>
            <p class="mt-1 max-w-xs text-[13px] text-muted-foreground">Try a name, email, phone number, appointment ID or #number.</p>
        </div>

        <div v-if="m.pending" class="space-y-1 p-2">
            <div v-for="i in 4" :key="i" class="flex items-center gap-3 px-1 py-2">
                <div class="skeleton size-8 rounded-full" />
                <div class="flex-1 space-y-1.5">
                    <div class="skeleton h-3 w-1/3" />
                    <div class="skeleton h-2.5 w-1/4" />
                </div>
            </div>
        </div>

        <div v-for="s in sections" :key="s.heading" role="group">
            <p class="px-2.5 pb-1.5 pt-3 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">{{ s.heading }}</p>
            <button
                v-for="it in s.items"
                :key="it.key"
                type="button"
                role="option"
                :data-selected="idx(it) === active"
                :aria-selected="idx(it) === active"
                :class="itemCls(it)"
                @mousedown.prevent
                @mousemove="active = idx(it)"
                @click="it.run()"
            >
                <template v-if="it.kind === 'hit'">
                    <UserAvatar v-if="'avatarUrl' in it.hit" :name="it.hit.title" :src="it.hit.avatarUrl" class="size-8 ring-0" />
                    <span v-else class="grid size-8 shrink-0 place-items-center rounded-lg border bg-card text-muted-foreground"><component :is="GROUP_ICON[it.type] ?? Search" class="size-4" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-2">
                            <span class="truncate font-medium">
                                <template v-for="(p, pi) in [parts(it.hit.title, m.term)]" :key="pi">{{ p[0] }}<mark v-if="p[1]" class="rounded-sm bg-primary-soft px-px text-primary">{{ p[1] }}</mark>{{ p[2] }}</template>
                            </span>
                            <span v-if="it.hit.matched" class="shrink-0 rounded bg-primary-soft px-1.5 py-px text-[10px] font-semibold uppercase tracking-wide text-primary">{{ it.hit.matched }}</span>
                        </span>
                        <span v-if="it.hit.subtitle" class="block truncate text-xs text-muted-foreground">
                            <template v-for="(p, pi) in [parts(prettySubtitle(it.hit.subtitle), m.term)]" :key="pi">{{ p[0] }}<mark v-if="p[1]" class="rounded-sm bg-primary-soft px-px text-primary">{{ p[1] }}</mark>{{ p[2] }}</template>
                        </span>
                    </span>
                    <StatusBadge v-if="it.hit.status" :status="it.hit.status" class="hidden sm:inline-flex" />
                    <span v-if="it.hit.meta" class="tabular hidden shrink-0 text-xs text-muted-foreground sm:block">{{ it.hit.meta }}</span>
                    <CornerDownLeft class="go size-3.5 shrink-0 text-muted-foreground transition-opacity" />
                </template>
                <template v-else-if="it.kind === 'recent'">
                    <span class="grid size-8 shrink-0 place-items-center rounded-lg text-muted-foreground"><Clock class="size-4" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-medium">{{ it.r.title }}</span>
                        <span v-if="it.r.subtitle" class="block truncate text-xs text-muted-foreground">{{ it.r.subtitle }}</span>
                    </span>
                    <ArrowRight class="go size-3.5 text-muted-foreground transition-opacity" />
                </template>
                <template v-else-if="it.kind === 'create'">
                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-primary-soft text-primary"><Plus class="size-4" /></span>
                    <span class="flex-1 font-medium">
                        <template v-for="(p, pi) in [parts(it.c.label, m.q.trim())]" :key="pi">{{ p[0] }}<mark v-if="p[1]" class="rounded-sm bg-primary-soft px-px text-primary">{{ p[1] }}</mark>{{ p[2] }}</template>
                    </span>
                    <CornerDownLeft class="go size-3.5 text-muted-foreground transition-opacity" />
                </template>
                <template v-else-if="it.kind === 'page'">
                    <span class="grid size-8 shrink-0 place-items-center rounded-lg border bg-card text-muted-foreground"><component :is="icon(it.p.icon)" class="size-4" /></span>
                    <span class="flex-1">
                        <template v-for="(p, pi) in [parts(it.p.label, m.q.trim())]" :key="pi">{{ p[0] }}<mark v-if="p[1]" class="rounded-sm bg-primary-soft px-px text-primary">{{ p[1] }}</mark>{{ p[2] }}</template>
                    </span>
                    <span v-if="it.p.section" class="text-xs text-muted-foreground">{{ it.p.section }}</span>
                    <ArrowRight class="go size-3.5 text-muted-foreground transition-opacity" />
                </template>
                <template v-else>
                    <span class="grid size-8 shrink-0 place-items-center rounded-lg border bg-card" :class="!it.danger && 'text-muted-foreground'"><component :is="it.Icon" class="size-4" /></span>
                    <span class="flex-1">{{ it.label }}</span>
                </template>
            </button>
        </div>
    </div>

    <div class="hidden items-center gap-4 border-t bg-muted/40 px-4 py-2 text-xs text-muted-foreground sm:flex">
        <span class="flex items-center gap-1"><kbd class="kbd">↑</kbd><kbd class="kbd">↓</kbd> navigate</span>
        <span class="flex items-center gap-1"><kbd class="kbd">↵</kbd> open</span>
        <span v-if="m.scopes.length > 1" class="flex items-center gap-1"><kbd class="kbd">Tab</kbd> filter</span>
        <span class="flex items-center gap-1"><kbd class="kbd">Esc</kbd> close</span>
        <span class="ml-auto hidden lg:block">Search by ID with <span class="font-mono text-foreground">#1024</span></span>
    </div>
</template>
