<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { AlertCircle, ExternalLink, Rotate3d } from 'lucide-vue-next';
import { TOUR_PROVIDER_LABEL, virtualTourLink } from '@/lib/artists/form';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/** Live preview of the "tour on another website" link, as the customer profile embeds it. */
const props = defineProps({ value: { type: String, default: '' } });
const settled = ref(props.value);
let t = null;
watch(
    () => props.value,
    (v) => {
        clearTimeout(t);
        t = setTimeout(() => (settled.value = v), 450);
    },
);
onBeforeUnmount(() => clearTimeout(t));
const loaded = ref(null);

const c = computed(() => {
    const raw = settled.value ?? '';
    if (!raw.trim()) return null;
    const link = virtualTourLink(raw);
    if (!link) return { ok: false, title: "This link can't be previewed", body: "It isn't a full web address. Paste the https:// link (or the embed code) from Kuula, Matterport, Momento360 or Google Maps." };
    const u = new URL(link.url);
    if (link.provider === 'matterport' && u.pathname.startsWith('/show') && !u.searchParams.get('m')) {
        return { ok: false, title: 'This Matterport link is missing its model ID', body: 'Matterport links look like https://my.matterport.com/show/?m=AbC123. Copy the Share link again in Matterport.', url: link.url };
    }
    if (!link.embed) {
        return {
            ok: false,
            title: "This link can't be previewed here",
            body:
                link.provider === 'google'
                    ? "Google Maps share links can't be shown inside other websites. Customers get a button that opens it in Google Maps. For a built-in view, use Share › Embed a map in Google Maps and paste that code."
                    : 'Only Kuula, Matterport, Momento360 and Google Maps embed links play on your profile. Customers get a button that opens this link in a new tab.',
            url: link.url,
        };
    }
    return { ok: true, url: link.url, provider: TOUR_PROVIDER_LABEL[link.provider] };
});
</script>

<template>
    <div v-if="c && !c.ok" class="flex gap-3 rounded-xl border border-dashed border-warning/50 bg-warning-soft/40 p-3" role="status">
        <AlertCircle class="mt-0.5 size-4 shrink-0 text-warning" />
        <div class="min-w-0 flex-1 space-y-1">
            <p class="text-[13px] font-semibold">{{ c.title }}</p>
            <p class="text-xs text-muted-foreground">{{ c.body }}</p>
            <a v-if="c.url" :href="c.url" target="_blank" rel="noreferrer noopener" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline">Open in new tab <ExternalLink class="size-3" /></a>
        </div>
    </div>
    <div v-else-if="c" class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="inline-flex flex-wrap items-center gap-2 text-[13px] font-medium">
                <Rotate3d class="size-4 text-muted-foreground" /> Link preview
                <Badge tone="info">{{ c.provider }}</Badge>
                <Badge tone="success">Customers see this</Badge>
            </p>
            <Button variant="outline" size="xs" :href="c.url" target="_blank" rel="noreferrer noopener">Open in new tab <ExternalLink /></Button>
        </div>
        <div class="relative overflow-hidden rounded-xl border bg-muted">
            <Skeleton v-if="loaded !== c.url" class="absolute inset-0 rounded-none" />
            <iframe
                :key="c.url"
                :src="c.url"
                title="Studio tour link preview"
                class="relative aspect-video w-full"
                allow="xr-spatial-tracking; fullscreen"
                sandbox="allow-scripts allow-same-origin allow-popups"
                referrerpolicy="strict-origin-when-cross-origin"
                loading="lazy"
                @load="loaded = c.url"
            />
        </div>
        <p class="text-xs text-muted-foreground">If the preview stays blank, the tour may be private. Check its sharing settings on {{ c.provider }}.</p>
    </div>
</template>
