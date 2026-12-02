<script setup>
import { computed } from 'vue';
import { ArrowRight } from 'lucide-vue-next';
import { COMPANY, LEGAL_FOOTER_LINKS, contactHref, fillCopyright, navItems } from '@/lib/site/chrome';
import { wpHref } from '@/lib/site/links';
import { site } from '@/lib/site/store';
import ChromeIcon from './ChromeIcon.vue';
import SiteLogo from './SiteLogo.vue';
import WpBlocks from './WpBlocks.js';
import WpLink from './WpLink.vue';
import WpSocial from './WpSocial.vue';

// The website footer (components/wp/wp-footer.tsx): "standard" (logo, links, social, copyright) or
// "custom" (sections designed with the page editor); the noir / bone designs have their own footer.
// The legal links and the company address are always shown.
const year = String(new Date().getFullYear());
const chrome = computed(() => site.chrome);
const f = computed(() => chrome.value.footer);
const t = computed(() => chrome.value.theme);
const h = computed(() => chrome.value.header);
const siteName = computed(() => h.value.logoText || 'TattooMe');
const links = computed(() => (f.value.links === 'main' ? navItems(chrome.value) : f.value.links === 'custom' ? f.value.customLinks : []));
const custom = computed(() => (f.value.mode === 'custom' || site.forceCustomFooter) && site.footerBlocks);
const freshFooter = computed(() => t.value.design !== 'classic' && !custom.value);
const copyright = computed(() => fillCopyright(f.value.copyright, year, siteName.value));
const footerLogoChrome = computed(() => ({
    ...chrome.value,
    header: {
        ...h.value,
        logoImage: h.value.footerLogoImage || h.value.logoImage,
        logoColor: h.value.logoType === 'text' ? '#0d0d0d' : h.value.logoColor,
        logoSize: Math.min(h.value.logoSize, 28),
    },
}));
const words = computed(() => t.value.marquee.split(',').map((w) => w.trim()).filter(Boolean));
const freshLogo = computed(() => (t.value.design === 'bone' ? h.value.footerLogoImage || h.value.logoImage : h.value.logoImage || h.value.footerLogoImage));
const bandTitle = computed(() => t.value.ctaBandTitle.replace(/\.\s*$/, ''));
const bandDot = computed(() => /\.\s*$/.test(t.value.ctaBandTitle));
const heading = 'mb-5 text-[12px] font-semibold tracking-[0.28em] text-[var(--tm-acc)] uppercase';
const linkCls = 'text-[15px] text-[var(--tm-muted)] transition-colors hover:text-[var(--tm-fg)]';
const hrefOf = (it) => (it.href ? wpHref(it.href) : contactHref(it.text));
</script>

<template>
    <!-- Noir / bone designs -->
    <footer v-if="freshFooter" class="tm-footer relative overflow-hidden bg-[var(--tm-bg)] font-[family-name:var(--tm-ui,var(--wp-josefin))] text-[var(--tm-fg)]">
        <section v-if="t.ctaBandTitle" class="tm-foot-band relative border-t border-[var(--tm-line)]">
            <div class="mx-auto max-w-[1232px] px-5 py-20 text-center md:py-28">
                <p class="tm-band-eyebrow mb-5 flex items-center justify-center gap-5 text-[12px] tracking-[0.32em] text-[var(--tm-acc)] uppercase">
                    <span aria-hidden="true" class="tm-band-rule" />
                    {{ siteName }}
                    <span aria-hidden="true" class="tm-band-rule" />
                </p>
                <h2 class="mx-auto max-w-5xl font-[family-name:var(--tm-title,var(--wp-yeseva))] text-[clamp(38px,6vw,84px)] leading-[1.02]" style="font-weight: var(--tm-title-w, 700)">
                    {{ bandTitle }}<span v-if="bandDot" aria-hidden="true" class="tm-band-dot" />
                </h2>
                <p v-if="t.ctaBandText" class="mx-auto mt-6 max-w-xl font-[family-name:var(--tm-body,var(--wp-mulish))] text-[16px] leading-relaxed text-[var(--tm-muted)]">{{ t.ctaBandText }}</p>
                <div v-if="t.cta1Label || t.cta2Label" class="mt-10 flex flex-wrap items-center justify-center gap-3">
                    <WpLink v-if="t.cta1Label" :href="wpHref(t.cta1Href)" raw class="tm-btn group/b">
                        {{ t.cta1Label }}
                        <ArrowRight class="size-4 transition-transform group-hover/b:translate-x-1" />
                    </WpLink>
                    <WpLink v-if="t.cta2Label" :href="wpHref(t.cta2Href)" raw class="tm-btn tm-btn-line">{{ t.cta2Label }}</WpLink>
                </div>
            </div>
        </section>
        <div v-if="words.length" class="tm-marquee border-y border-[var(--tm-line)] py-5" aria-hidden="true">
            <div class="tm-marquee-track">
                <span v-for="k in [0, 1]" :key="k" class="flex shrink-0 items-center">
                    <span v-for="(w, i) in words" :key="i" class="flex items-center whitespace-nowrap">
                        <span class="px-8 font-[family-name:var(--tm-title,var(--wp-yeseva))] text-[clamp(28px,3.4vw,46px)] leading-none" style="font-weight: var(--tm-title-w, 700)">{{ w }}</span>
                        <span class="text-[18px] text-[var(--tm-acc)]">✦</span>
                    </span>
                </span>
            </div>
        </div>
        <div class="mx-auto grid max-w-[1232px] gap-12 px-5 pt-16 pb-12 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1.2fr_1fr]">
            <div>
                <WpLink v-if="f.showLogo" href="/" class="inline-block">
                    <img v-if="h.logoType === 'image' && freshLogo" :src="freshLogo" :alt="siteName" class="h-9 w-auto" />
                    <span v-else class="font-[family-name:var(--tm-title,var(--wp-yeseva))] text-[34px] leading-none">{{ siteName }}</span>
                </WpLink>
                <p v-if="f.tagline" class="mt-5 max-w-xs font-[family-name:var(--tm-body,var(--wp-mulish))] text-[14px] leading-relaxed text-[var(--tm-muted)]">{{ f.tagline }}</p>
                <div v-if="f.showSocial && chrome.social.length" class="tm-social mt-6 text-[var(--tm-fg)]">
                    <WpSocial :items="chrome.social" icon-class="size-[17px]" />
                </div>
            </div>
            <nav v-if="links.length" aria-label="Footer">
                <p :class="heading">Explore</p>
                <ul class="space-y-3">
                    <li v-for="m in links" :key="m.label"><WpLink :href="wpHref(m.href)" raw :class="linkCls">{{ m.label }}</WpLink></li>
                </ul>
            </nav>
            <div v-if="chrome.topBar.items.length">
                <p :class="heading">Visit &amp; contact</p>
                <ul class="space-y-3.5">
                    <li v-for="it in chrome.topBar.items" :key="it.id">
                        <a
                            :href="hrefOf(it)"
                            :target="/^https?:/i.test(hrefOf(it)) ? '_blank' : undefined"
                            :rel="/^https?:/i.test(hrefOf(it)) ? 'noopener noreferrer' : undefined"
                            :class="`flex items-start gap-3 ${linkCls}`"
                        >
                            <ChromeIcon v-if="it.icon !== 'none'" :name="it.icon" class="mt-1 size-4 text-[var(--tm-acc)]" />
                            <span>{{ it.text }}</span>
                        </a>
                    </li>
                </ul>
            </div>
            <nav aria-label="Legal">
                <p :class="heading">Legal</p>
                <ul class="space-y-3">
                    <li v-for="[label, href] in LEGAL_FOOTER_LINKS" :key="label"><WpLink :href="href" :class="linkCls">{{ label }}</WpLink></li>
                </ul>
            </nav>
        </div>
        <div class="border-t border-[var(--tm-line)]">
            <div class="mx-auto flex max-w-[1232px] flex-col items-center justify-between gap-2 px-5 py-6 text-center text-[13px] text-[var(--tm-muted)] md:flex-row md:text-left">
                <p>{{ f.copyright ? copyright : `© ${siteName}` }}</p>
                <p v-if="f.showAddress">{{ COMPANY.address }}</p>
            </div>
        </div>
    </footer>

    <!-- Classic design -->
    <footer v-else class="font-[family-name:var(--tm-ui,var(--wp-josefin))]" :style="{ backgroundColor: f.bg || '#fff', color: f.color || '#3f3f3f' }">
        <div v-if="custom" class="overflow-x-clip"><WpBlocks :blocks="site.footerBlocks" :edit="site.editFooter" /></div>
        <div v-else class="mx-auto max-w-[1232px] px-5 pt-[30px] lg:px-[30px]">
            <div class="flex flex-col items-center gap-4 py-4 md:flex-row md:gap-8">
                <div v-if="f.showLogo || (f.showSocial && chrome.social.length)" class="flex flex-col items-center gap-2 md:w-[25.6%] md:items-start">
                    <WpLink v-if="f.showLogo" href="/" class="text-[#0d0d0d]"><SiteLogo :chrome="footerLogoChrome" /></WpLink>
                    <div v-if="f.showSocial && chrome.social.length" :style="{ color: f.linkColor || '#555' }">
                        <WpSocial :items="chrome.social" icon-class="size-[18px]" />
                    </div>
                </div>
                <div class="space-y-1 text-center md:text-left">
                    <p v-if="f.tagline" class="text-[15px] leading-relaxed">{{ f.tagline }}</p>
                    <p v-if="f.copyright" class="text-[14px] opacity-80">{{ copyright }}</p>
                </div>
            </div>
            <nav v-if="links.length" aria-label="Footer" class="py-6">
                <ul class="flex flex-wrap justify-center gap-x-1 gap-y-1">
                    <li v-for="m in links" :key="m.label">
                        <WpLink
                            :href="wpHref(m.href)"
                            raw
                            class="block px-[18px] py-2.5 text-[14px] font-semibold tracking-wide uppercase transition-opacity hover:opacity-70"
                            :style="{ color: f.linkColor || '#000' }"
                            >{{ m.label }}</WpLink
                        >
                    </li>
                </ul>
            </nav>
        </div>
        <div class="mx-auto max-w-[1232px] px-5 pb-[30px] lg:px-[30px]">
            <div class="space-y-1.5 border-t border-current/15 pt-5 text-center text-[12px] opacity-90">
                <nav aria-label="Legal">
                    <ul class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1">
                        <li v-for="([label, href], i) in LEGAL_FOOTER_LINKS" :key="label" class="inline-flex items-center gap-3">
                            <span v-if="i > 0" aria-hidden="true">·</span>
                            <WpLink :href="href" class="hover:underline">{{ label }}</WpLink>
                        </li>
                    </ul>
                </nav>
                <p v-if="f.showAddress">{{ COMPANY.address }}</p>
                <p>© TattooMe</p>
            </div>
        </div>
    </footer>
</template>
