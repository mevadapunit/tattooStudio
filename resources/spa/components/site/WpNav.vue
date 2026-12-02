<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { ChevronDown, Menu, X } from 'lucide-vue-next';
import { auth, ROLE_HOME } from '@/lib/auth';
import { cn } from '@/lib/utils';
import { navItems } from '@/lib/site/chrome';
import { wpHref } from '@/lib/site/links';
import { site } from '@/lib/site/store';
import { wpFont } from '@/lib/site/style';
import SiteLogo from './SiteLogo.vue';
import WpLink from './WpLink.vue';

/** Menu bar over the hero image: logo, links with dropdowns, optional button, side panel on phones (components/wp/wp-header.tsx). */
const route = useRoute();
const path = computed(() => route.path);
const chrome = computed(() => site.chrome);
const h = computed(() => chrome.value.header);
const fresh = computed(() => chrome.value.theme.design !== 'classic');
const sticky = computed(() => h.value.sticky || fresh.value);

const open = ref(false);
watch(path, () => (open.value = false));
const toggleRef = ref(null);
const dialogRef = ref(null);
const barRef = ref(null);
const escaped = ref(null);
const stuck = ref(false);
const barH = ref(0);
const pinned = computed(() => sticky.value && stuck.value);

let io = null;
function observe() {
    io?.disconnect();
    io = null;
    if (!sticky.value) return;
    const el = barRef.value?.parentElement;
    if (!el) return;
    barH.value = el.offsetHeight;
    io = new IntersectionObserver(([e]) => {
        if (!e) return;
        const gone = !e.isIntersecting && e.boundingClientRect.bottom <= 0;
        if (!gone) barH.value = el.offsetHeight;
        stuck.value = gone;
    });
    io.observe(el);
}
onMounted(observe);
watch(sticky, () => nextTick(observe));
onBeforeUnmount(() => io?.disconnect());

const tabbables = () =>
    Array.from(dialogRef.value?.querySelectorAll('a[href], button:not([tabindex="-1"]), summary') ?? []).filter((el) => el.getClientRects().length > 0);
function onKey(e) {
    if (e.key === 'Escape') return (open.value = false);
    if (e.key !== 'Tab') return;
    const els = tabbables();
    if (!els.length) return;
    const first = els[0];
    const last = els[els.length - 1];
    const inside = dialogRef.value?.contains(document.activeElement);
    if (e.shiftKey && (document.activeElement === first || !inside)) {
        e.preventDefault();
        last.focus();
    } else if (!e.shiftKey && (document.activeElement === last || !inside)) {
        e.preventDefault();
        first.focus();
    }
}
watch(open, async (v) => {
    if (v) {
        await nextTick();
        tabbables()[0]?.focus();
        window.addEventListener('keydown', onKey);
        document.body.style.overflow = 'hidden';
    } else {
        window.removeEventListener('keydown', onKey);
        document.body.style.overflow = '';
        toggleRef.value?.focus();
    }
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    document.body.style.overflow = '';
});

// Signed in: "Login" becomes a link to the user's dashboard.
const items = computed(() =>
    navItems(chrome.value).map((m) => (wpHref(m.href) === '/sign-in' && auth.user ? { ...m, label: 'Dashboard', href: ROLE_HOME[auth.user.role] ?? '/' } : m)),
);
const btn = computed(() => (h.value.button.show && h.value.button.label ? h.value.button : null));
const vars = computed(() => ({
    '--nav-c': h.value.color || 'rgba(255,255,255,.8)',
    '--nav-h': h.value.hoverColor || (fresh.value ? 'var(--tm-acc)' : '#fff'),
    '--dd-bg': h.value.dropBg || (fresh.value ? 'var(--tm-surface)' : '#fff'),
    '--dd-c': h.value.dropColor || (fresh.value ? 'var(--tm-fg)' : '#0d0d0d'),
    '--dd-hbg': h.value.dropHoverBg || (fresh.value ? 'var(--tm-acc)' : '#2f7cff'),
    '--dd-hc': h.value.dropHoverColor || (fresh.value ? 'var(--tm-acc-fg)' : '#fff'),
    fontFamily: wpFont(h.value.fontFamily) ?? 'var(--tm-ui, var(--wp-mulish)), sans-serif',
}));
const itemText = computed(() => ({
    fontSize: `${h.value.fontSize}px`,
    fontWeight: Number(h.value.fontWeight),
    textTransform: h.value.uppercase ? 'uppercase' : undefined,
    letterSpacing: h.value.uppercase ? '0.04em' : undefined,
}));
const center = computed(() => h.value.layout === 'center');
const isActive = (href) => !!href && href !== '/' && (path.value === href || path.value.startsWith(`${href}/`));
const newTab = (href, nt) => nt || /^https?:\/\//i.test(href);
const drawerChrome = computed(() => ({
    ...chrome.value,
    header: { ...h.value, logoSize: Math.min(h.value.logoSize, 20), logoHeight: Math.min(h.value.logoHeight, 36), logoColor: '#fff' },
}));
function escDropdown(e, m) {
    if (e.key !== 'Escape' || !m.children?.length) return;
    escaped.value = m.label;
    e.currentTarget.querySelector('a')?.focus();
}
function blurItem(e, m) {
    if (!e.currentTarget.contains(e.relatedTarget) && escaped.value === m.label) escaped.value = null;
}
</script>

<template>
    <nav aria-label="Main" class="relative z-20" :style="vars">
        <div v-if="pinned" :style="{ height: `${barH}px` }" aria-hidden="true" />
        <div
            ref="barRef"
            :class="cn(pinned && 'fixed inset-x-0 top-0 z-40', pinned && (fresh ? 'tm-glass' : 'shadow-lg'))"
            :style="{ backgroundColor: h.background === 'solid' || (pinned && !fresh) ? h.bgColor || '#111111' : undefined }"
        >
            <div
                :class="
                    cn(
                        'mx-auto flex min-h-[50px] max-w-[1272px] items-center justify-between gap-6 px-5 py-2.5',
                        center ? 'lg:flex-col lg:gap-1 lg:py-3' : 'md:py-0',
                    )
                "
            >
                <RouterLink to="/" class="shrink-0 text-white"><SiteLogo :chrome="chrome" /></RouterLink>
                <div
                    :class="
                        cn(
                            'hidden min-w-0 items-center gap-6',
                            fresh ? 'flex-1 justify-end pl-4 xl:flex' : 'lg:flex',
                            !fresh && (h.layout === 'spread' ? 'flex-1 pl-6 xl:pl-[52px]' : center ? 'justify-center' : 'flex-1 justify-end'),
                        )
                    "
                >
                    <ul
                        :class="
                            cn('flex min-w-0 items-center gap-4', fresh ? 'shrink-0 gap-x-5' : h.layout === 'spread' ? 'flex-1 justify-between' : 'gap-x-7')
                        "
                    >
                        <li
                            v-for="m in items"
                            :key="m.label"
                            class="group/dd relative"
                            @keydown="escDropdown($event, m)"
                            @mouseleave="escaped === m.label && (escaped = null)"
                            @focusout="blurItem($event, m)"
                        >
                            <WpLink
                                :href="wpHref(m.href)"
                                raw
                                :target="newTab(wpHref(m.href), m.newTab) ? '_blank' : undefined"
                                :style="itemText"
                                :class="
                                    cn(
                                        'relative flex items-center gap-1 py-2.5 leading-6 whitespace-nowrap text-[var(--nav-c)] transition-colors after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-[var(--nav-h)] after:opacity-0 after:transition-opacity hover:text-[var(--nav-h)] group-hover/dd:text-[var(--nav-h)]',
                                        h.underline && 'hover:after:opacity-100 group-hover/dd:after:opacity-100',
                                        isActive(wpHref(m.href)) && cn('text-[var(--nav-h)]', h.underline && 'after:opacity-100'),
                                    )
                                "
                            >
                                {{ m.label }}
                                <ChevronDown v-if="m.children?.length" class="size-3.5" :stroke-width="3" />
                            </WpLink>
                            <div
                                v-if="m.children?.length"
                                :class="
                                    cn(
                                        'invisible absolute top-full left-0 z-30 pt-2.5 opacity-0 transition-opacity duration-100 ease-linear group-focus-within/dd:visible group-focus-within/dd:opacity-100 group-hover/dd:visible group-hover/dd:opacity-100',
                                        escaped === m.label && 'invisible! opacity-0!',
                                    )
                                "
                            >
                                <ul class="tm-dd w-[200px] bg-[var(--dd-bg)] shadow-[0_0_5px_2px_rgba(0,0,0,0.04)]">
                                    <li v-for="c in m.children" :key="c.label">
                                        <WpLink
                                            :href="wpHref(c.href)"
                                            raw
                                            :target="newTab(wpHref(c.href), c.newTab) ? '_blank' : undefined"
                                            class="block border-b border-[rgba(128,128,128,0.2)] bg-[var(--dd-bg)] px-5 py-2.5 font-[family-name:var(--tm-ui,var(--wp-josefin))] text-[14px] leading-[21px] font-semibold text-[var(--dd-c)] hover:bg-[var(--dd-hbg)] hover:text-[var(--dd-hc)] focus-visible:bg-[var(--dd-hbg)] focus-visible:text-[var(--dd-hc)] focus-visible:outline-none"
                                        >
                                            {{ c.label }}
                                        </WpLink>
                                    </li>
                                </ul>
                            </div>
                        </li>
                    </ul>
                    <WpLink
                        v-if="btn"
                        :href="wpHref(btn.href)"
                        raw
                        :target="newTab(wpHref(btn.href), btn.newTab) ? '_blank' : undefined"
                        :class="
                            cn(
                                'inline-flex shrink-0 items-center rounded-full px-5 py-2 text-[14px] font-semibold whitespace-nowrap transition-opacity hover:opacity-85',
                                fresh ? 'max-[1600px]:hidden' : 'max-xl:hidden',
                            )
                        "
                        :style="{ backgroundColor: btn.bg || 'var(--tm-acc, #2f7cff)', color: btn.color || 'var(--tm-acc-fg, #fff)' }"
                    >
                        {{ btn.label }}
                    </WpLink>
                </div>
                <button
                    ref="toggleRef"
                    type="button"
                    aria-label="Open menu"
                    :aria-expanded="open"
                    :class="cn('grid size-10 place-items-center rounded-md text-white', fresh ? 'xl:hidden' : 'lg:hidden')"
                    @click="open = true"
                >
                    <Menu class="size-7" />
                </button>
            </div>
        </div>

        <div v-if="open" ref="dialogRef" :class="cn('fixed inset-0 z-50', fresh ? 'xl:hidden' : 'lg:hidden')" role="dialog" aria-modal="true" aria-label="Menu">
            <button type="button" tabindex="-1" aria-hidden="true" aria-label="Close menu" class="absolute inset-0 bg-black/60" @click="open = false" />
            <div class="tm-drawer absolute inset-y-0 right-0 flex w-[300px] max-w-[85vw] flex-col overflow-y-auto bg-[#191919] p-6 text-white">
                <div class="mb-6 flex items-center justify-between gap-3">
                    <SiteLogo :chrome="drawerChrome" />
                    <button type="button" aria-label="Close menu" class="grid size-9 shrink-0 place-items-center rounded-md" @click="open = false">
                        <X class="size-6" />
                    </button>
                </div>
                <ul class="space-y-1">
                    <li v-for="m in items" :key="m.label">
                        <details v-if="m.children?.length" class="group/m">
                            <summary class="flex cursor-pointer list-none items-center justify-between py-2.5 text-[15px] text-white/85">
                                {{ m.label }}
                                <ChevronDown class="size-4 transition-transform group-open/m:rotate-180" />
                            </summary>
                            <ul class="mb-2 border-l border-white/15 pl-4">
                                <li>
                                    <WpLink :href="wpHref(m.href)" raw :target="newTab(wpHref(m.href), m.newTab) ? '_blank' : undefined" class="block py-2 text-[14px] text-white/70 hover:text-white">{{ m.label }}</WpLink>
                                </li>
                                <li v-for="c in m.children" :key="c.label">
                                    <WpLink :href="wpHref(c.href)" raw :target="newTab(wpHref(c.href), c.newTab) ? '_blank' : undefined" class="block py-2 text-[14px] text-white/70 hover:text-white">{{ c.label }}</WpLink>
                                </li>
                            </ul>
                        </details>
                        <WpLink
                            v-else
                            :href="wpHref(m.href)"
                            raw
                            :target="newTab(wpHref(m.href), m.newTab) ? '_blank' : undefined"
                            :class="cn('block py-2.5 text-[15px] text-white/85 hover:text-white', isActive(wpHref(m.href)) && 'text-white underline underline-offset-4')"
                        >
                            {{ m.label }}
                        </WpLink>
                    </li>
                </ul>
                <WpLink
                    v-if="btn"
                    :href="wpHref(btn.href)"
                    raw
                    :target="newTab(wpHref(btn.href), btn.newTab) ? '_blank' : undefined"
                    class="mt-6 inline-flex w-full shrink-0 items-center justify-center rounded-full px-5 py-2 text-[14px] font-semibold whitespace-nowrap transition-opacity hover:opacity-85"
                    :style="{ backgroundColor: btn.bg || 'var(--tm-acc, #2f7cff)', color: btn.color || 'var(--tm-acc-fg, #fff)' }"
                >
                    {{ btn.label }}
                </WpLink>
            </div>
        </div>
    </nav>
</template>
