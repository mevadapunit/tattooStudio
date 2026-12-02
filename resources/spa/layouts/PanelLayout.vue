<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router';
import { Menu, MoreHorizontal, PanelLeftClose, PanelLeftOpen, X } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle, TooltipProvider } from 'reka-ui';
import { auth, ROLE_HOME } from '@/lib/auth';
import { icon } from '@/lib/icons';
import { isActive } from '@/components/shell/nav';
import Logo from '@/components/brand/Logo.vue';
import CollapsedNav from '@/components/shell/CollapsedNav.vue';
import NavSections from '@/components/shell/NavSections.vue';
import UserMenu from '@/components/shell/UserMenu.vue';
import NotificationBell from '@/components/shell/NotificationBell.vue';
import WorkspaceCard from '@/components/shell/WorkspaceCard.vue';
import ThemeToggle from '@/components/ui/ThemeToggle.vue';
import Tooltip from '@/components/ui/Tooltip.vue';
import HeaderSearch from '@/components/shell/HeaderSearch.vue';
import CommandPalette from '@/components/shell/CommandPalette.vue';
import LiveUpdates from '@/components/shell/LiveUpdates.vue';
import ImpersonationBanner from '@/components/shell/ImpersonationBanner.vue';
import PlanNotices from '@/components/shell/PlanNotices.vue';
import LockedPage from '@/components/shell/LockedPage.vue';
import { gatedRoute, PRE_AGREEMENT } from '@/components/shell/plan';

/**
 * Optional mounts other modules drop in (built even before they exist):
 *  - components/legal/*Gate.vue, components/privacy/*Gate.vue: overlays (e.g. LegalAcceptGate);
 *  - every other .vue there (e.g. DeletionBanner): banners above the page content.
 * Each receives `role` (ADMIN | ARTIST | SALES | STUDIO_ADMIN | CUSTOMER) as a prop.
 */
const EXTRAS = Object.entries(import.meta.glob(['../components/legal/*.vue', '../components/privacy/*.vue'], { eager: true, import: 'default' }));
const GATES = EXTRAS.filter(([p]) => /Gate\.vue$/.test(p)).map(([, c]) => c);
const BANNERS = EXTRAS.filter(([p]) => !/Gate\.vue$/.test(p) && /Banner\.vue$/.test(p)).map(([, c]) => c);

/**
 * Panel shell from tattoome-next (components/shell/app-shell.tsx): collapsible sidebar on desktop,
 * drawer + bottom bar on phones, frosted top bar.
 */
const COLLAPSE_KEY = 'tm:sidebar-collapsed';
const route = useRoute();
const router = useRouter();
const user = computed(() => auth.user);
const navKey = computed(() => (user.value.role === 'ARTIST' && user.value.studioAdmin ? 'STUDIO_ADMIN' : user.value.role));
/** Pages that use the whole screen (Admin › Site pages editor). */
const FULL_BLEED = /^\/admin\/site-pages\/[^/]+$/;
const fullBleed = computed(() => FULL_BLEED.test(route.path));

// Limited Access: gated artist pages show the lock + upgrade prompt (the API refuses them too).
const isArtist = computed(() => user.value.role === 'ARTIST' && !user.value.studioAdmin);
const gate = computed(() => (isArtist.value ? gatedRoute(route.path) : null));
const locked = computed(() => Boolean(gate.value && user.value.plan?.locked?.includes(gate.value.feature)));

// Admin / sales without two-step login (when the auth module requires it): setup screen first.
watch(
    () => user.value?.twoFactorSetupRequired,
    (v) => v && router.replace('/two-step-setup'),
    { immediate: true },
);

// Like Laravel: an artist who hasn't signed the license agreement can only open the agreement
// (plus subscription, notifications and settings) until they sign.
const mustSign = computed(() => isArtist.value && user.value.agreementSigned === false);
const preAgreement = computed(() => PRE_AGREEMENT.some((p) => route.path === p || route.path.startsWith(`${p}/`)));
watch(
    [mustSign, preAgreement],
    ([must, allowed]) => {
        if (must && !allowed) {
            toast.info('Please sign your artist agreement first', { id: 'agreement-gate' });
            router.replace('/studio/agreement');
        }
    },
    { immediate: true },
);
const root = computed(() => ROLE_HOME[user.value.role]);
const sections = computed(() => user.value.nav.sections);
const mobileItems = computed(() => sections.value.flatMap((s) => s.items).filter((i) => i.mobile).slice(0, 4));

const collapsed = ref(localStorage.getItem(COLLAPSE_KEY) === '1');
const drawer = ref(false);
watch(() => route.path, () => (drawer.value = false));

function toggleCollapsed() {
    collapsed.value = !collapsed.value;
    try {
        localStorage.setItem(COLLAPSE_KEY, collapsed.value ? '1' : '0');
    } catch {}
}

/** Bottom-bar label: "My quotes" → "Quotes". */
const shortLabel = (label) => label.replace(/^My /, '');

// "[" toggles the sidebar, like Linear / Stripe.
function onKey(e) {
    const t = e.target;
    if (e.key === '[' && !e.metaKey && !e.ctrlKey && !(t && (t.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName)))) toggleCollapsed();
}
onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <TooltipProvider>
        <LiveUpdates />
        <CommandPalette />
        <ImpersonationBanner />
        <component :is="c" v-for="(c, i) in BANNERS" :key="`b${i}`" :role="navKey" />
        <component :is="c" v-for="(c, i) in GATES" :key="`g${i}`" :role="navKey" />

        <div class="min-h-dvh bg-background lg:flex">
            <!-- Desktop sidebar -->
            <aside
                :class="[
                    'sidebar-surface sticky top-0 z-30 hidden h-dvh shrink-0 flex-col shadow-[1px_0_0_var(--card-border),4px_0_16px_-12px_rgb(16_24_40/0.18)] transition-[width] duration-300 ease-[cubic-bezier(0.2,0.8,0.2,1)] lg:flex',
                    collapsed ? 'w-[60px]' : 'w-60',
                ]"
            >
                <div :class="['flex h-14 items-center pl-4 pr-2.5', collapsed && 'justify-center px-0']">
                    <Tooltip v-if="collapsed" side="right">
                        <template #content>Expand sidebar <kbd class="ml-1 rounded border border-current/30 px-1 text-[10px]">[</kbd></template>
                        <button
                            type="button"
                            aria-label="Expand sidebar"
                            class="group/mark relative grid size-10 place-items-center rounded-xl bg-ink text-sm font-bold text-ink-foreground outline-none ring-1 ring-transparent transition-colors hover:bg-muted hover:text-foreground hover:ring-input focus-visible:bg-muted focus-visible:text-foreground dark:bg-muted dark:text-foreground dark:ring-input dark:hover:bg-input/60"
                            @click="toggleCollapsed"
                        >
                            <span class="transition-opacity group-hover/mark:opacity-0 group-focus-visible/mark:opacity-0">T</span>
                            <PanelLeftOpen class="absolute size-[18px] opacity-0 transition-opacity group-hover/mark:opacity-100 group-focus-visible/mark:opacity-100" />
                        </button>
                    </Tooltip>
                    <div v-else class="grid w-full grid-cols-[2rem_1fr_2rem] items-center gap-2">
                        <span aria-hidden="true" />
                        <div class="flex justify-center"><Logo :to="root" class="h-5 w-[120px]" /></div>
                        <Tooltip side="right">
                            <template #content>Collapse sidebar <kbd class="ml-1 rounded border border-current/30 px-1 text-[10px]">[</kbd></template>
                            <button
                                type="button"
                                aria-label="Collapse sidebar"
                                class="grid size-8 place-items-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                                @click="toggleCollapsed"
                            >
                                <PanelLeftClose class="size-[18px]" />
                            </button>
                        </Tooltip>
                    </div>
                </div>
                <div :class="['px-3 pb-3 pt-1', collapsed && 'px-2']">
                    <WorkspaceCard :collapsed="collapsed" />
                </div>
                <div :class="['scrollbar-pretty flex-1 overflow-y-auto border-t border-[var(--card-border)] px-3 pb-4 pt-3', collapsed && 'px-2']">
                    <CollapsedNav v-if="collapsed" :sections="sections" :root="root" />
                    <NavSections v-else :sections="sections" :root="root" />
                </div>
            </aside>

            <div class="relative isolate flex min-w-0 flex-1 flex-col">
                <!-- Ambient glow pinned to the viewport while the content scrolls over it. -->
                <div aria-hidden="true" class="pointer-events-none sticky top-0 -z-10 h-0">
                    <div class="ambient-glow absolute inset-x-0 top-0 h-dvh" />
                </div>

                <header class="glass-header sticky top-0 z-40 flex h-14 items-center gap-2 px-3 sm:px-6 md:grid md:grid-cols-[1fr_minmax(0,34rem)_1fr]">
                    <div class="flex min-w-0 items-center gap-1 md:justify-self-start">
                        <DialogRoot v-model:open="drawer">
                            <button type="button" class="grid size-9 place-items-center rounded-lg hover:bg-muted lg:hidden" aria-label="Open menu" @click="drawer = true">
                                <Menu class="size-5" />
                            </button>
                            <DialogPortal>
                                <DialogOverlay class="fixed inset-0 z-50 bg-black/40 backdrop-blur-sm data-[state=open]:animate-fade-in" />
                                <DialogContent class="sidebar-surface fixed inset-y-0 left-0 z-50 flex w-[84vw] max-w-72 flex-col shadow-2xl outline-none data-[state=open]:animate-slide-in">
                                    <div class="grid h-14 grid-cols-[2rem_1fr_2rem] items-center gap-2 border-b px-4">
                                        <span aria-hidden="true" />
                                        <div class="flex justify-center"><Logo :to="root" class="h-5 w-[120px]" /></div>
                                        <DialogClose class="grid size-8 place-items-center rounded-lg hover:bg-muted" aria-label="Close menu"><X class="size-4" /></DialogClose>
                                    </div>
                                    <DialogTitle class="sr-only">Navigation</DialogTitle>
                                    <DialogDescription class="sr-only">Main navigation</DialogDescription>
                                    <div class="px-3 pt-3"><WorkspaceCard /></div>
                                    <div class="scrollbar-pretty flex-1 overflow-y-auto px-3 py-4">
                                        <NavSections :sections="sections" :root="root" @navigate="drawer = false" />
                                    </div>
                                </DialogContent>
                            </DialogPortal>
                        </DialogRoot>
                        <div class="lg:hidden"><Logo :to="root" class="h-5 w-[104px]" /></div>
                    </div>

                    <div class="flex flex-1 justify-end md:w-full md:justify-center">
                        <HeaderSearch />
                    </div>

                    <div class="flex items-center gap-0.5 md:justify-self-end">
                        <NotificationBell :inbox="`${root}/notifications`" />
                        <ThemeToggle class="hidden sm:grid" />
                        <div class="ml-1"><UserMenu /></div>
                    </div>
                </header>

                <main id="main" :class="['min-w-0 flex-1', fullBleed ? 'flex min-h-0 flex-col pb-[60px] lg:pb-0' : 'px-4 pb-28 pt-6 sm:px-6 lg:px-8 lg:pb-12 lg:pt-8']">
                    <div :key="route.path" :class="fullBleed ? 'flex min-h-0 w-full flex-1 flex-col' : 'mx-auto w-full min-w-0 max-w-7xl animate-page'">
                        <PlanNotices v-if="isArtist && !(mustSign && !preAgreement)" :limited="Boolean(user.plan?.limited)" :path="route.path" />
                        <LockedPage v-if="locked" :title="gate.title" :message="user.plan?.message" />
                        <RouterView v-else />
                    </div>
                </main>
            </div>

            <!-- Phone bottom bar -->
            <nav
                aria-label="Quick"
                class="safe-bottom fixed inset-x-0 bottom-0 z-40 grid border-t bg-background/90 px-2 pt-1.5 backdrop-blur-xl lg:hidden"
                :style="{ gridTemplateColumns: `repeat(${mobileItems.length + 1}, minmax(0, 1fr))` }"
            >
                <component
                    :is="item.to ? RouterLink : 'a'"
                    v-for="item in mobileItems"
                    :key="item.to || item.href"
                    :to="item.to || undefined"
                    :href="item.href || undefined"
                    :aria-current="item.to && isActive(route.path, item.to, root) ? 'page' : undefined"
                    :class="[
                        'flex flex-col items-center gap-0.5 rounded-lg py-1 text-[11px] font-medium transition-colors',
                        item.to && isActive(route.path, item.to, root) ? 'text-primary' : 'text-muted-foreground',
                    ]"
                >
                    <span :class="['grid h-7 w-12 place-items-center rounded-full transition-all duration-200', item.to && isActive(route.path, item.to, root) && 'bg-primary-soft']">
                        <component :is="icon(item.icon)" class="size-[18px]" />
                    </span>
                    <span class="max-w-full truncate">{{ shortLabel(item.label) }}</span>
                </component>
                <button type="button" class="flex flex-col items-center gap-0.5 py-1 text-[11px] font-medium text-muted-foreground" @click="drawer = true">
                    <span class="grid h-7 w-12 place-items-center"><MoreHorizontal class="size-[18px]" /></span>
                    More
                </button>
            </nav>
        </div>
    </TooltipProvider>
</template>
