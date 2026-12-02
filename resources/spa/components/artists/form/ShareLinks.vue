<script setup>
import { computed, ref } from 'vue';
import { Check, Copy, ExternalLink, Images, Link2, UserRound } from 'lucide-vue-next';
import { toast } from '@/lib/toast';
import { artistSlug } from '@/lib/artists/options';
import Button from '@/components/ui/Button.vue';

/** Short public links an artist can paste into their Instagram bio: /a/{slug} and /a/{slug}/work. */
const props = defineProps({ username: { type: String, required: true }, self: Boolean });
const links = computed(() => {
    const u = encodeURIComponent(artistSlug(props.username));
    const site = window.location.origin;
    return [
        { key: 'profile', icon: UserRound, label: 'Profile', hint: 'Your full profile: about, shop, hours, reviews, request a quote.', url: `${site}/a/${u}` },
        { key: 'work', icon: Images, label: 'Artwork', hint: 'A page with just your tattoos, plus Request a quote.', url: `${site}/a/${u}/work` },
    ];
});
const copied = ref(null);
async function copy(l) {
    try {
        await navigator.clipboard.writeText(l.url);
        copied.value = l.key;
        toast.success(`${l.label} link copied.`);
        setTimeout(() => copied.value === l.key && (copied.value = null), 2000);
    } catch {
        toast.error("Couldn't copy. Select the link and copy it by hand.");
    }
}
</script>

<template>
    <div class="card mb-6">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b px-5 py-4">
            <div class="min-w-0 space-y-0.5">
                <h2 class="text-[15px] font-semibold">
                    <span class="inline-flex items-center gap-2"><Link2 class="size-4 text-primary" /> {{ self ? 'Your links for Instagram' : 'Public links' }}</span>
                </h2>
                <p class="text-[13px] text-muted-foreground">
                    {{ self ? 'Copy a link and paste it in your Instagram bio (Edit profile › Links) so followers can see your work and book.' : 'Short links the artist can share in their Instagram bio.' }}
                </p>
            </div>
        </div>
        <div class="grid gap-3 p-5 sm:grid-cols-2">
            <div v-for="l in links" :key="l.key" class="flex min-w-0 flex-col gap-2 rounded-lg border bg-muted/30 p-3">
                <div class="space-y-0.5">
                    <div class="flex items-center gap-1.5 text-sm leading-5 font-medium"><component :is="l.icon" class="size-4 shrink-0 text-muted-foreground" /> {{ l.label }}</div>
                    <div class="text-xs leading-4 text-muted-foreground">{{ l.hint }}</div>
                </div>
                <div class="truncate rounded-md border bg-background px-2.5 py-2 font-mono text-xs leading-4 select-all" :title="l.url">{{ l.url.replace(/^https?:\/\//, '') }}</div>
                <div class="flex flex-wrap gap-2">
                    <Button size="xs" @click="copy(l)"><Check v-if="copied === l.key" /><Copy v-else /> {{ copied === l.key ? 'Copied' : 'Copy link' }}</Button>
                    <Button size="xs" variant="outline" :href="l.url" target="_blank" rel="noreferrer"><ExternalLink /> Open</Button>
                </div>
            </div>
        </div>
    </div>
</template>
