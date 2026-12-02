<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { CheckCircle2, Clock, GraduationCap, Lock, Play, RotateCcw, SearchX, Sparkles, Trophy } from 'lucide-vue-next';
import { useList } from '@/composables/useList';
import { progressHeadline } from '@/lib/content/tutorials';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import Pagination from '@/components/data/Pagination.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import ProgressBar from '@/components/content/ProgressBar.vue';
import TutorialThumb from '@/components/content/TutorialThumb.vue';

const list = useList('/content/tutorials', { sort: 'id', pageSize: 12, filters: { category: '' } });
const progress = computed(() => list.extra.progress ?? null);
const categories = computed(() => list.extra.categories ?? []);
const filtered = computed(() => Boolean(list.state.q || list.state.filters.category));
const done = computed(() => progress.value && progress.value.total > 0 && progress.value.watched >= progress.value.total);

// Animate the bar from 0 on first paint.
const shown = ref(0);
onMounted(() => watch(() => progress.value?.percent, (p) => setTimeout(() => (shown.value = p ?? 0), 80), { immediate: true }));

function clear() {
    list.state.q = '';
    list.state.filters.category = '';
}
</script>

<template>
    <PageHeader title="Tutorials" description="Short videos that walk you through TattooMe. Watch them in order to unlock the next one." />

    <div class="card relative mb-6 animate-rise overflow-hidden p-5 sm:p-6">
        <div class="pointer-events-none absolute -right-16 -top-20 size-56 rounded-full bg-primary/10 blur-3xl" />
        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-4">
                <span :class="['grid size-12 shrink-0 place-items-center rounded-xl', done ? 'bg-success-soft text-success' : 'bg-primary-soft text-primary']">
                    <Trophy v-if="done" class="size-6" />
                    <GraduationCap v-else class="size-6" />
                </span>
                <div class="min-w-0 space-y-1">
                    <template v-if="!progress">
                        <Skeleton class="h-5 w-64 max-w-full" />
                        <Skeleton class="h-3.5 w-40" />
                    </template>
                    <template v-else>
                        <p class="text-xs font-semibold uppercase tracking-wide text-primary">Your learning journey</p>
                        <p class="text-[17px] font-semibold tracking-tight">{{ progressHeadline(progress) }}</p>
                        <p class="text-[13px] text-muted-foreground">
                            <span class="tabular font-medium text-foreground">{{ progress.watched }}</span> of
                            <span class="tabular font-medium text-foreground">{{ progress.total }}</span> tutorials watched
                        </p>
                    </template>
                </div>
            </div>
            <div class="w-full sm:w-72">
                <div class="mb-1.5 flex items-baseline justify-between">
                    <span class="text-xs font-medium text-muted-foreground">Progress</span>
                    <span class="tabular text-2xl font-semibold tracking-tight">{{ progress ? `${progress.percent}%` : '—' }}</span>
                </div>
                <ProgressBar :percent="shown" />
            </div>
        </div>
    </div>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search by title, category…" />
        <FilterSelect v-model="list.state.filters.category" label="Category" :options="categories.map((c) => ({ value: c, label: c }))" />
    </ListToolbar>

    <div v-if="list.loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        <div v-for="i in 8" :key="i" class="card overflow-hidden" :style="{ opacity: 1 - i * 0.07 }">
            <Skeleton class="aspect-video w-full rounded-none" />
            <div class="space-y-2.5 p-4"><Skeleton class="h-4 w-20" /><Skeleton class="h-4 w-3/4" /><Skeleton class="h-3 w-full" /><Skeleton class="h-8 w-32" /></div>
        </div>
    </div>
    <div v-else-if="list.error" class="card"><LoadError :error="list.error" @retry="list.reload()" /></div>
    <div v-else-if="!list.rows.length" class="card">
        <EmptyState
            :icon="filtered ? SearchX : GraduationCap"
            :title="filtered ? 'No tutorials match your search' : 'No tutorials available'"
            :body="filtered ? 'Try a different title or category.' : 'Check back later for new tutorials.'"
        >
            <template v-if="filtered" #action><Button variant="outline" size="sm" @click="clear">Clear filters</Button></template>
        </EmptyState>
    </div>
    <template v-else>
        <div :class="['grid gap-4 transition-opacity sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4', list.fetching && 'opacity-60']">
            <component
                :is="t.state === 'locked' ? 'div' : RouterLink"
                v-for="(t, i) in list.rows"
                :key="`${list.meta?.page}-${t.id}`"
                :to="t.state === 'locked' ? undefined : `/studio/tutorials/${t.id}`"
                :aria-disabled="t.state === 'locked' || undefined"
                :title="t.state === 'locked' ? 'Complete the previous tutorial first' : undefined"
                :style="{ '--i': i }"
                :class="[
                    'card stagger group flex flex-col overflow-hidden transition-[box-shadow,transform] duration-200',
                    t.state !== 'locked' && 'hover:-translate-y-0.5 hover:shadow-[var(--shadow-card-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary',
                    t.state === 'current' && 'ring-2 ring-primary/40',
                    t.state === 'locked' && 'cursor-not-allowed opacity-70',
                ]"
            >
                <div class="relative">
                    <TutorialThumb :url="t.thumbnailUrl" :class="['aspect-video', t.state === 'locked' && 'grayscale']" />
                    <span
                        :class="[
                            'tabular absolute left-3 top-3 grid size-7 place-items-center rounded-full text-xs font-semibold shadow-sm',
                            t.state === 'watched' ? 'bg-success text-white' : t.state === 'current' ? 'bg-primary text-primary-foreground' : 'bg-card/90 text-muted-foreground',
                        ]"
                    >
                        <CheckCircle2 v-if="t.state === 'watched'" class="size-4" />
                        <template v-else>{{ t.position }}</template>
                    </span>
                    <span v-if="t.state === 'locked'" class="absolute inset-0 grid place-items-center bg-background/40 backdrop-blur-[1px]">
                        <span class="grid size-10 place-items-center rounded-full bg-card text-muted-foreground shadow"><Lock class="size-4" /></span>
                    </span>
                    <span v-if="t.videoDuration" class="tabular absolute bottom-2 right-2 rounded-md bg-black/75 px-1.5 py-0.5 text-[11px] font-medium text-white">{{ t.videoDuration }}</span>
                </div>
                <div class="flex flex-1 flex-col gap-2 p-4">
                    <div class="flex items-center gap-2">
                        <Badge :tone="t.state === 'watched' ? 'success' : t.state === 'current' ? 'info' : 'neutral'">{{ t.category || 'N/A' }}</Badge>
                        <span v-if="t.state === 'watched'" class="text-xs font-medium text-success">Watched</span>
                        <span v-if="t.state === 'current'" class="inline-flex items-center gap-1 text-xs font-medium text-primary"><Sparkles class="size-3" /> Up next</span>
                    </div>
                    <p class="line-clamp-2 text-[15px] font-semibold leading-snug">{{ t.title }}</p>
                    <p class="line-clamp-2 text-[13px] text-muted-foreground">{{ t.titleDescription || 'Complete this tutorial to learn more.' }}</p>
                    <div class="mt-auto flex items-center justify-between gap-2 pt-2">
                        <span class="inline-flex items-center gap-1 text-xs text-muted-foreground"><Clock class="size-3.5" /> {{ t.videoDuration || '00:00' }}</span>
                        <span v-if="t.state === 'watched'" class="inline-flex items-center gap-1 text-[13px] font-medium text-foreground/80 group-hover:text-primary"><RotateCcw class="size-3.5" /> Rewatch</span>
                        <span v-else-if="t.state === 'current'" class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-primary px-2.5 text-[13px] font-medium text-primary-foreground [&_svg]:size-4"><Play /> Watch tutorial</span>
                        <span v-else class="text-xs font-medium text-muted-foreground">Complete previous first</span>
                    </div>
                </div>
            </component>
        </div>
        <div v-if="list.meta && list.meta.lastPage > 1" class="card mt-4 overflow-hidden">
            <Pagination :meta="list.meta" @page="list.setPage" @page-size="list.setPageSize" />
        </div>
    </template>
</template>
