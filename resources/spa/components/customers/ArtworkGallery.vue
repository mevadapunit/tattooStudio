<script setup>
import { ref, watch } from 'vue';
import { ImageIcon } from 'lucide-vue-next';
import { api } from '@/lib/api';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/** Client profile › Artworks: artworks tagged with this customer, 8 at a time with "Load more". */
const props = defineProps({ customerId: { type: Number, required: true }, artistId: { type: String, default: null } });

const items = ref([]);
const page = ref(0);
const hasMore = ref(false);
const loading = ref(true);
const loadingMore = ref(false);

async function load(next) {
    const res = await api.get(`/customers/${props.customerId}/artworks`, { page: next, artistId: props.artistId || undefined });
    items.value = next === 1 ? res.data : [...items.value, ...res.data];
    hasMore.value = res.hasMore;
    page.value = next;
}
watch(
    () => [props.customerId, props.artistId],
    async () => {
        loading.value = true;
        try {
            await load(1);
        } catch {
            items.value = [];
        } finally {
            loading.value = false;
        }
    },
    { immediate: true },
);
async function more() {
    loadingMore.value = true;
    try {
        await load(page.value + 1);
    } finally {
        loadingMore.value = false;
    }
}
</script>

<template>
    <div v-if="loading" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <Skeleton v-for="i in 4" :key="i" class="aspect-square rounded-xl" />
    </div>
    <EmptyState v-else-if="!items.length" :icon="ImageIcon" title="No artwork for this client yet" body="Artworks you tag with this customer show up here." />
    <div v-else class="space-y-4">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <a
                v-for="(a, i) in items"
                :key="a.id"
                :href="a.imageUrl ?? undefined"
                target="_blank"
                rel="noreferrer"
                class="stagger group relative overflow-hidden rounded-xl border bg-muted"
                :style="{ '--i': i }"
            >
                <img v-if="a.imageUrl" :src="a.imageUrl" :alt="a.title" class="aspect-square w-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy" />
                <div v-else class="aspect-square w-full" />
                <span class="absolute inset-x-0 bottom-0 truncate bg-gradient-to-t from-black/70 to-transparent px-2 pb-1.5 pt-6 text-xs font-medium text-white">{{ a.title }}</span>
            </a>
        </div>
        <div v-if="hasMore" class="text-center">
            <Button variant="outline" size="sm" :loading="loadingMore" loading-text="Loading" @click="more">Load more</Button>
        </div>
    </div>
</template>
