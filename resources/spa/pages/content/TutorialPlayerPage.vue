<script setup>
import { computed, ref, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { CheckCircle2, ChevronLeft, ChevronRight, Clock, Lock, PartyPopper, Play } from 'lucide-vue-next';
import { DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { toast } from '@/lib/toast';
import { useRequest } from '@/composables/useRequest';
import PageHeader from '@/components/data/PageHeader.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import ProgressBar from '@/components/content/ProgressBar.vue';
import TutorialVideo from '@/components/content/TutorialVideo.vue';

const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();

const { data, loading, error, reload } = useRequest(() => api.get(`/content/tutorials/${encodeURIComponent(props.id)}`), { deps: () => props.id });
const t = computed(() => data.value);
const completing = ref(false);
const result = ref(null);
watch(() => props.id, () => (result.value = null));

async function complete() {
    completing.value = true;
    try {
        result.value = await api.post(`/content/tutorials/${t.value.id}/complete`);
        reload();
    } catch (e) {
        toast.error(e.message);
    } finally {
        completing.value = false;
    }
}
const back = { to: '/studio/tutorials', label: 'All tutorials' };
</script>

<template>
    <div class="mx-auto max-w-4xl">
        <div v-if="loading && !t">
            <PageHeader title="Tutorial" :back="back" />
            <Skeleton class="aspect-video w-full rounded-xl" />
            <div class="mt-5 space-y-3"><Skeleton class="h-4 w-24" /><Skeleton class="h-7 w-2/3" /><Skeleton class="h-4 w-full" /></div>
        </div>

        <div v-else-if="error">
            <PageHeader title="Tutorial" :back="back" />
            <div class="card">
                <EmptyState v-if="error.status === 404" title="Tutorial not found" :body="error.message">
                    <template #action><Button variant="outline" to="/studio/tutorials">Back to tutorials</Button></template>
                </EmptyState>
                <LoadError v-else :error="error" @retry="reload" />
            </div>
        </div>

        <template v-else-if="t">
            <PageHeader :title="t.title" :back="back">
                <template #description>
                    <span class="flex flex-wrap items-center gap-2 text-[13px]">
                        <span v-if="t.position" class="tabular font-medium">Tutorial {{ t.position }} of {{ t.progress.total }}</span>
                        <span v-if="t.position" aria-hidden="true">·</span>
                        <Badge tone="info">{{ t.category || 'N/A' }}</Badge>
                        <span class="inline-flex items-center gap-1"><Clock class="size-3.5" /> {{ t.videoDuration || '00:00' }}</span>
                    </span>
                </template>
            </PageHeader>

            <TutorialVideo :kind="t.kind" :video-url="t.videoUrl" :link="t.link" :title="t.title" class="animate-rise" />

            <div class="mt-5 flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0 flex-1 animate-page space-y-2">
                    <h2 class="text-[15px] font-semibold">About this tutorial</h2>
                    <p class="whitespace-pre-line text-sm leading-relaxed text-muted-foreground">{{ t.titleDescription || 'Complete this tutorial to learn more.' }}</p>
                </div>

                <Card class="w-full shrink-0 lg:w-72">
                    <CardBody class="space-y-3">
                        <template v-if="t.state === 'watched'">
                            <div class="flex items-center gap-2 text-sm font-semibold text-success"><CheckCircle2 class="size-5" /> Completed</div>
                            <p v-if="t.completedAt" class="text-xs text-muted-foreground">Finished {{ fmtDate(t.completedAt) }}</p>
                        </template>
                        <template v-else>
                            <p class="text-[13px] text-muted-foreground">Finished watching? Mark it as completed to unlock the next tutorial.</p>
                            <Button class="w-full" :loading="completing" loading-text="Saving" @click="complete"><CheckCircle2 /> Mark as completed</Button>
                        </template>
                        <div class="space-y-1.5 border-t pt-3">
                            <p class="tabular text-xs text-muted-foreground">{{ t.progress.watched }} of {{ t.progress.total }} watched · {{ t.progress.percent }}%</p>
                            <ProgressBar :percent="t.progress.percent" />
                        </div>
                    </CardBody>
                </Card>
            </div>

            <div class="mt-8 grid gap-3 border-t pt-5 sm:grid-cols-2">
                <RouterLink v-if="t.prev" :to="`/studio/tutorials/${t.prev.id}`" class="card group flex items-center gap-3 p-3.5 transition-colors hover:bg-row-hover">
                    <ChevronLeft class="size-4 text-muted-foreground transition-transform group-hover:-translate-x-0.5" />
                    <span class="min-w-0">
                        <span class="block text-xs text-muted-foreground">Previous</span>
                        <span class="block truncate text-sm font-medium">{{ t.prev.title }}</span>
                    </span>
                </RouterLink>
                <span v-else class="hidden sm:block" />
                <template v-if="t.next">
                    <div v-if="t.next.locked" class="card flex items-center justify-end gap-3 p-3.5 text-right opacity-60" title="Complete this tutorial to unlock the next one">
                        <span class="min-w-0">
                            <span class="block text-xs text-muted-foreground">Next · locked</span>
                            <span class="block truncate text-sm font-medium">{{ t.next.title }}</span>
                        </span>
                        <Lock class="size-4 text-muted-foreground" />
                    </div>
                    <RouterLink v-else :to="`/studio/tutorials/${t.next.id}`" class="card group flex items-center justify-end gap-3 p-3.5 text-right transition-colors hover:bg-row-hover">
                        <span class="min-w-0">
                            <span class="block text-xs text-muted-foreground">Next</span>
                            <span class="block truncate text-sm font-medium">{{ t.next.title }}</span>
                        </span>
                        <ChevronRight class="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                    </RouterLink>
                </template>
            </div>
        </template>

        <!-- Completion popup: not dismissable by outside click / Esc, like the Blade SweetAlert. -->
        <DialogRoot :open="Boolean(result)">
            <DialogPortal>
                <DialogOverlay class="fixed inset-0 z-50 bg-black/45 backdrop-blur-[2px] data-[state=open]:animate-fade-in" />
                <DialogContent
                    class="fixed inset-x-0 bottom-0 z-50 rounded-t-2xl border bg-popover p-6 pb-[max(env(safe-area-inset-bottom),1.5rem)] text-center shadow-2xl outline-none data-[state=open]:animate-rise sm:inset-x-auto sm:bottom-auto sm:left-1/2 sm:top-1/2 sm:w-full sm:max-w-md sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-2xl sm:pb-6"
                    @escape-key-down.prevent
                    @pointer-down-outside.prevent
                    @interact-outside.prevent
                >
                    <div class="mx-auto mb-4 grid size-14 animate-pop place-items-center rounded-full bg-success-soft text-success"><PartyPopper class="size-7" /></div>
                    <DialogTitle class="text-lg font-bold">Tutorial completed</DialogTitle>
                    <DialogDescription class="mt-1 text-sm text-muted-foreground">
                        Up next: <span class="font-medium text-foreground">{{ result?.next?.title ?? 'All tutorials completed!' }}</span>
                    </DialogDescription>
                    <div v-if="result?.progress" class="mx-auto mt-5 max-w-xs space-y-1.5">
                        <p class="tabular text-[13px] text-muted-foreground">
                            {{ result.progress.watched }} of {{ result.progress.total }} complete — <b class="text-primary">{{ result.progress.percent }}%</b>
                        </p>
                        <ProgressBar :percent="result.progress.percent" />
                    </div>
                    <div class="mt-6 flex flex-col gap-2">
                        <Button v-if="result?.next" size="lg" class="max-w-full" @click="router.push(`/studio/tutorials/${result.next.id}`)">
                            <Play /> <span class="truncate">Start next: {{ result.next.title }}</span>
                        </Button>
                        <Button size="lg" :variant="result?.next ? 'ghost' : 'primary'" @click="router.push('/studio/tutorials')">Back to tutorials</Button>
                    </div>
                </DialogContent>
            </DialogPortal>
        </DialogRoot>
    </div>
</template>
