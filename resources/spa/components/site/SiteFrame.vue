<script setup>
import { onBeforeUnmount, onMounted } from 'vue';
import { cn } from '@/lib/utils';
import { loadSiteFonts } from '@/lib/site/fonts';
import { listenChromePreview, loadChrome } from '@/lib/site/store';
import ThemeFrame from './ThemeFrame.vue';
import WpFooter from './WpFooter.vue';
import WpTopBar from './WpTopBar.vue';
import { usePreviewBridge } from './preview-bridge';

/**
 * The website frame shared by every public page (app/(wp)/layout.tsx and app/(site)/layout.tsx): top strip,
 * page (whose banner carries the menu), footer, all from Admin › Site pages › Header & footer.
 * variant "wp": the imported tattoome.net pages (light, Josefin Sans) · "site": app pages (contact, locator…).
 * `bridge`: apply the admin editor's banner edits when shown in its preview iframe (app pages).
 */
const props = defineProps({ variant: { type: String, default: 'site' }, bridge: { type: Boolean, default: true }, preview: Boolean });
loadSiteFonts();
loadChrome();
let off = null;
onMounted(() => (off = listenChromePreview()));
onBeforeUnmount(() => off?.());
if (props.bridge) usePreviewBridge();
</script>

<template>
    <ThemeFrame
        :preview="preview"
        :class="
            cn(
                'flex min-h-dvh flex-col',
                variant === 'wp' ? 'wp-site bg-white font-[family-name:var(--wp-josefin)] text-[16px] leading-[1.4] font-light text-[#3f3f3f] [color-scheme:light]' : 'bg-background',
            )
        "
    >
        <WpTopBar />
        <slot />
        <div v-if="variant !== 'wp'" class="mt-auto [color-scheme:light]"><WpFooter /></div>
        <WpFooter v-else />
    </ThemeFrame>
</template>
