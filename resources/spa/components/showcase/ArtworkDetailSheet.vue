<script setup>
import { computed, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { Eye, Heart, Lock, Maximize2, MessageCircle, Pencil, Trash2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import Lightbox from '@/components/ui/Lightbox.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Sheet from '@/components/ui/Sheet.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import { isArtist, isManager } from '@/lib/showcase/options';
import BrandIcon from './BrandIcon.vue';

/** Artwork quick view: image, details, engagement and the Meta post status with its errors. */
const props = defineProps({ id: { type: Number, default: null } });
const emit = defineEmits(['close', 'edit', 'delete']);

const open = computed({ get: () => !!props.id, set: (v) => !v && emit('close') });
const a = ref(null);
const error = ref(null);
const zoom = ref(null);

async function load() {
    error.value = null;
    a.value = null;
    if (!props.id) return;
    try {
        a.value = await api.get(`/showcase/artworks/${props.id}`);
    } catch (e) {
        error.value = e;
    }
}
watch(() => props.id, load, { immediate: true });
defineExpose({ reload: load });

const details = computed(() =>
    a.value
        ? [
              ...(isManager.value ? [{ label: 'Artist', value: a.value.artist ? `${a.value.artist.name} (@${a.value.artist.username})` : null }] : []),
              { label: 'Customer', value: a.value.customer ? `${a.value.customer.name} · ${a.value.customer.email}` : null },
              { label: 'Style', value: a.value.style?.title },
              { label: 'Subject', value: a.value.subject?.title },
              { label: 'Placement', value: a.value.placement?.title },
              { label: 'Location', value: [a.value.zipcode, a.value.country].filter(Boolean).join(', ') || null },
          ]
        : [],
);
const platforms = [
    { key: 'facebook', name: 'Facebook page' },
    { key: 'instagram', name: 'Instagram' },
];
const statusText = (s) => (s === 'posted' ? 'Published' : s === 'failed' ? "Couldn't publish" : 'Not published');
</script>

<template>
    <Sheet v-model:open="open" wide :title="a?.title ?? 'Artwork'" :description="a ? `Uploaded ${fmtDate(a.createdAt)}` : null">
        <LoadError v-if="error" :error="error" @retry="load" />
        <div v-else-if="!a" class="space-y-4">
            <Skeleton class="aspect-square w-full rounded-xl" />
            <Skeleton class="h-4 w-1/2" />
            <Skeleton class="h-4 w-1/3" />
        </div>
        <div v-else class="space-y-6">
            <button v-if="a.imageUrl" type="button" class="group relative block w-full overflow-hidden rounded-xl border bg-muted" aria-label="View full size" @click="zoom = 0">
                <img :src="a.imageUrl" :alt="a.title" class="mx-auto max-h-[60dvh] w-auto object-contain transition-transform duration-500 group-hover:scale-[1.02]" />
                <span class="absolute right-3 top-3 grid size-8 place-items-center rounded-full bg-black/50 text-white opacity-0 transition-opacity group-hover:opacity-100"><Maximize2 class="size-4" /></span>
            </button>
            <div v-else class="grid aspect-[4/3] place-items-center rounded-xl border bg-muted text-[13px] text-muted-foreground">Image file not found</div>

            <div class="flex flex-wrap items-center gap-2">
                <Badge v-if="a.isPrivate" tone="warning"><Lock class="size-3" /> Customer only</Badge>
                <Badge v-else tone="success">Public</Badge>
                <span class="ml-auto flex items-center gap-4 text-[13px] text-muted-foreground">
                    <span class="tabular flex items-center gap-1" title="Likes"><Heart class="size-4" /> {{ a.counts.likes }}</span>
                    <span class="tabular flex items-center gap-1" title="Comments"><MessageCircle class="size-4" /> {{ a.counts.comments }}</span>
                    <span class="tabular flex items-center gap-1" title="Views"><Eye class="size-4" /> {{ a.counts.views }}</span>
                </span>
            </div>

            <DescriptionList :items="details" />

            <section class="space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-[15px] font-semibold">Social media</h3>
                    <RouterLink v-if="isArtist" to="/studio/social" class="text-[13px] font-medium text-primary hover:underline">Meta settings</RouterLink>
                </div>
                <div v-for="p in platforms" :key="p.key" class="card p-3">
                    <div class="flex items-center gap-3">
                        <span class="grid size-8 place-items-center rounded-lg bg-muted"><BrandIcon :name="p.key" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium">{{ p.name }}</p>
                            <p :class="['text-xs', a.social[p.key].status === 'failed' ? 'text-danger' : 'text-muted-foreground']">{{ statusText(a.social[p.key].status) }}</p>
                        </div>
                        <Badge v-if="a.social[p.key].status === 'posted'" tone="success">Posted</Badge>
                    </div>
                    <Alert v-if="a.social[p.key].status === 'failed' && a.social[p.key].error" tone="danger" class="mt-3">
                        <span class="break-words">{{ a.social[p.key].error }}</span>
                        <RouterLink v-if="isArtist" to="/studio/social" class="mt-1 block font-semibold text-primary hover:underline">Update social media credentials</RouterLink>
                    </Alert>
                </div>
            </section>
        </div>
        <template v-if="a" #footer>
            <Button variant="outline" class="text-danger hover:text-danger sm:mr-auto" @click="emit('delete', a)"><Trash2 /> Delete</Button>
            <Button @click="emit('edit', a)"><Pencil /> Edit</Button>
        </template>
        <Lightbox v-if="a?.imageUrl" v-model:index="zoom" :images="[a.imageUrl]" :alt="a.title" />
    </Sheet>
</template>
