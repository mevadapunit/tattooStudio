<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { CheckCircle2, Lightbulb, MapPin, Palette, RotateCcw, ScanSearch, Search, Sparkles, Tag } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { cn } from '@/lib/utils';
import { useRequest } from '@/composables/useRequest';
import SitePage from '@/components/public/SitePage.vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import FileDrop from '@/components/ui/FileDrop.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Spinner from '@/components/ui/Spinner.vue';

/**
 * /ai-artwork/upload (tattoome-next components/site/tools/tattoo-analyzer.tsx): upload a tattoo photo; AI names its
 * subject, placement, body spot and style. The photo is never stored; a few analyses per day per visitor.
 */
const TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const DESCRIPTION = 'Upload a tattoo image to identify its subject, placement, and body location';
const config = useRequest(() => api.get('/public/ai-artwork/config'));
const file = ref(null);
const typeError = ref(null);
const busy = ref(false);
const error = ref(null);
const result = ref(null);
const bar = ref(0);
const resultsEl = ref(null);
const preview = ref(null);
watch(file, (f) => {
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = f ? URL.createObjectURL(f) : null;
});
onBeforeUnmount(() => preview.value && URL.revokeObjectURL(preview.value));
watch([busy, result, error], ([b, r, e]) => (b || r || e) && nextTick(() => resultsEl.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })));
watch(result, (r) => {
    bar.value = 0;
    if (r) setTimeout(() => (bar.value = r.confidence), 100);
});

function pick(f) {
    if (f && !TYPES.includes(f.type)) {
        typeError.value = 'Please upload an image file (JPEG, PNG, WEBP)';
        return;
    }
    typeError.value = null;
    file.value = f;
    result.value = null;
    error.value = null;
}
const waitText = (sec) => (!sec ? '' : sec >= 90 ? ` You can try again in about ${Math.ceil(sec / 60)} minutes.` : ` You can try again in ${sec} seconds.`);
async function analyze() {
    if (!file.value) return (error.value = 'Please select an image to analyze');
    const perIpDay = config.data.value?.perIpDay ?? 10;
    const ok = await confirmAction({
        title: 'Analyze this tattoo?',
        description: `AI looks at your photo to suggest its subject, placement and style. The photo isn't saved anywhere. You can run up to ${perIpDay} analyses a day.`,
        confirmLabel: 'Analyze tattoo',
    });
    if (!ok) return;
    busy.value = true;
    error.value = null;
    result.value = null;
    try {
        const fd = new FormData();
        fd.append('image', file.value);
        result.value = await api.upload('/public/ai-artwork/analyze', fd);
    } catch (e) {
        if (!isApiError(e)) error.value = 'An error occurred while analyzing the image. Please try again.';
        else error.value = (e.fields?.image ?? e.message) + (e.code === 'RATE_LIMITED' ? waitText(e.meta?.retryAfter) : '');
    } finally {
        busy.value = false;
    }
}
function reset() {
    file.value = null;
    result.value = null;
    error.value = null;
    typeError.value = null;
}
const lines = computed(() => String(result.value?.description ?? '').split('\n').map((l) => l.trim()).filter(Boolean));
const details = computed(() => {
    const d = result.value?.details ?? {};
    return [['Style', d.style], ['Color Scheme', d.colorScheme], ['Estimated Size', d.estimatedSize], ['Body Part', d.bodyPart]];
});
const matches = computed(() =>
    result.value
        ? [
              { title: 'Subject Category', icon: Tag, m: result.value.subject },
              { title: 'Placement Category', icon: MapPin, m: result.value.placement },
              { title: 'Body Placement Mapping', icon: MapPin, m: result.value.bodyPlacement, value: result.value.bodyPlacement.value },
          ]
        : [],
);
const c = computed(() => result.value?.confidence ?? 0);
</script>

<template>
    <SitePage path="ai-artwork/upload" title="Tattoo Image Analyzer" :intro="`${DESCRIPTION}.`" width="max-w-3xl" :fallback-description="`${DESCRIPTION}. Free AI tattoo analysis: style, color scheme, size and placement in seconds.`">
        <div v-if="config.loading.value" class="card space-y-4 p-5 sm:p-6" aria-busy="true">
            <Skeleton class="h-40 rounded-xl" />
            <Skeleton class="h-11 rounded-lg" />
        </div>
        <div v-else-if="!config.data.value?.enabled" class="card">
            <EmptyState
                :icon="Sparkles"
                title="The tattoo analyzer isn't available right now"
                :body="config.error.value ? 'We couldn\'t reach the analyzer. Please check your connection and try again.' : 'Please check back later. In the meantime you can browse artists by style.'"
            >
                <template #action>
                    <Button v-if="config.error.value" variant="outline" @click="config.reload()"><RotateCcw /> Try again</Button>
                    <Button v-else variant="outline" to="/artist-profile">Find an artist</Button>
                </template>
            </EmptyState>
        </div>
        <div v-else class="space-y-6">
            <div class="card space-y-5 p-5 sm:p-6">
                <FileDrop :model-value="file" :accept="TYPES.join(',')" :max-mb="config.data.value.maxMb" label="Click to upload or drag and drop" :hint="`JPEG, PNG, WEBP (Max ${config.data.value.maxMb}MB)`" @update:model-value="pick" @error="typeError = $event" />
                <p v-if="typeError" class="-mt-3 text-xs font-medium text-danger">{{ typeError }}</p>
                <Button size="lg" class="w-full" :loading="busy" loading-text="Analyzing…" :disabled="!file" @click="analyze"><ScanSearch /> Analyze Tattoo</Button>
                <p class="text-center text-xs text-muted-foreground">Your photo is only used for this analysis and is never stored. Up to {{ config.data.value.perIpDay }} analyses a day.</p>
            </div>

            <div ref="resultsEl" class="scroll-mt-24">
                <div v-if="busy" role="status" class="card flex animate-rise flex-col items-center px-6 py-10 text-center">
                    <Spinner class="size-9 text-primary" />
                    <p class="mt-4 text-sm font-medium">Analyzing your tattoo image...</p>
                    <p class="mt-1 text-xs text-muted-foreground">This may take a few seconds</p>
                </div>
                <Alert v-else-if="error" tone="danger" title="Analysis Failed">{{ error }}</Alert>
                <section v-else-if="result" class="card animate-rise overflow-hidden" aria-labelledby="analysis-title">
                    <div class="flex flex-col gap-4 border-b bg-primary-soft/50 p-5 sm:flex-row sm:items-start sm:p-6">
                        <img v-if="preview" :src="preview" alt="Your tattoo photo" class="h-40 w-full rounded-xl object-cover sm:size-28 sm:shrink-0" />
                        <div class="min-w-0 space-y-1.5">
                            <h2 id="analysis-title" class="flex items-center gap-2 text-lg font-semibold"><CheckCircle2 class="size-5 text-success" /> Analysis Results</h2>
                            <p v-for="(l, i) in lines" :key="i" class="text-sm text-foreground/80">{{ l }}</p>
                        </div>
                    </div>
                    <div class="space-y-6 p-5 sm:p-6">
                        <div>
                            <h3 class="mb-3 flex items-center gap-2 text-[15px] font-semibold"><Palette class="size-4 text-muted-foreground" /> Tattoo Details</h3>
                            <dl class="grid grid-cols-2 gap-3 md:grid-cols-4">
                                <div v-for="[label, value] in details" :key="label" class="min-w-0 rounded-xl border bg-muted/40 p-3">
                                    <dt class="text-[11px] font-medium tracking-wider text-primary uppercase">{{ label }}</dt>
                                    <dd class="mt-1 text-sm font-medium break-words">{{ value }}</dd>
                                </div>
                            </dl>
                        </div>
                        <div v-for="x in matches" :key="x.title">
                            <h3 class="mb-3 flex items-center gap-2 text-[15px] font-semibold"><component :is="x.icon" class="size-4 text-muted-foreground" /> {{ x.title }}</h3>
                            <div v-if="x.m.matched" class="flex items-start gap-3 rounded-xl border border-success/30 bg-success-soft p-4">
                                <CheckCircle2 class="mt-0.5 size-5 shrink-0 text-success" />
                                <div class="min-w-0">
                                    <p class="text-base font-semibold break-words">{{ x.m.name }}</p>
                                    <p v-if="x.value" class="mt-0.5 font-mono text-xs break-all text-muted-foreground">Value: {{ x.value }}</p>
                                    <p class="mt-1 text-[13px] text-foreground/75">{{ x.m.reason }}</p>
                                </div>
                            </div>
                            <div v-else class="flex items-start gap-3 rounded-xl border border-warning/40 bg-warning-soft p-4">
                                <Lightbulb class="mt-0.5 size-5 shrink-0 text-warning" />
                                <div class="min-w-0">
                                    <p class="text-base font-semibold break-words">New Suggestion: {{ x.m.name }}</p>
                                    <p class="mt-1 text-[13px] text-foreground/75">{{ x.m.reason }}</p>
                                    <Badge tone="warning" class="mt-2">Suggested New Category</Badge>
                                </div>
                            </div>
                        </div>
                        <div class="border-t pt-4">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <span class="text-sm text-muted-foreground" title="Based on AI's certainty about this classification">Analysis Confidence</span>
                                <span class="text-sm font-semibold text-primary">{{ c }}%</span>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-muted" role="progressbar" :aria-valuenow="c" aria-valuemin="0" aria-valuemax="100" aria-label="Analysis confidence">
                                <div class="h-full rounded-full bg-success transition-[width] duration-700 ease-in-out" :style="{ width: `${bar}%` }" />
                            </div>
                            <p class="mt-3 flex items-center gap-2 text-xs text-muted-foreground">
                                <span :class="cn('size-2 shrink-0 rounded-full', c >= 80 ? 'bg-success' : c >= 60 ? 'bg-warning' : 'bg-danger')" />
                                {{ c >= 80 ? 'High confidence - Clear tattoo identification' : c >= 60 ? 'Moderate confidence - Consider manual verification' : 'Low confidence - Please review the results carefully' }}
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t bg-muted/30 px-5 py-3 sm:flex-row sm:justify-end">
                        <Button variant="outline" @click="reset"><RotateCcw /> Analyze another tattoo</Button>
                        <Button :to="result.style ? `/artist-profile?style=${encodeURIComponent(result.style)}` : '/artist-profile'"><Search /> {{ result.style ? `Find ${result.style} artists` : 'Find an artist' }}</Button>
                    </div>
                </section>
            </div>
        </div>
    </SitePage>
</template>
