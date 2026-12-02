<script setup>
import { computed } from 'vue';
import { AlertTriangle, CheckCircle2, Globe, Lock, XCircle } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { media } from '@/lib/site/links';
import { SEO_LIMITS, SITE_NAME, contentStats, plainText, seoChecks, seoScore, seoTitleOf, sitePathProblem, slugifyPath } from '@/lib/site/editor-model';
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import Group from './Group.vue';
import MediaField from './MediaField.vue';
import Row from './Row.vue';
import ScoreDot from './ScoreDot.vue';
import TextField from './TextField.vue';
import ToggleField from './ToggleField.vue';

// SEO tab: address (slug), search title and description with a Google-style preview, the social share card,
// indexing, and a checklist that updates as you type.
const props = defineProps({ draft: { type: Object, required: true }, kind: { type: String, default: 'CONTENT' }, lockedPath: Boolean, siteUrl: { type: String, default: '' }, redirects: { type: Array, default: () => [] }, pageImages: { type: Array, default: () => [] } });
const emit = defineEmits(['set', 'removeRedirect']);
const set = (p) => emit('set', p);
const title = computed(() => seoTitleOf(props.draft));
const desc = computed(() => props.draft.seoDescription?.trim() || '');
const pathProblem = computed(() => (props.lockedPath ? null : sitePathProblem(props.draft.path)));
const url = computed(() => `${props.siteUrl.replace(/\/+$/, '')}/${props.draft.path}`);
const checks = computed(() => seoChecks(props.draft, props.kind));
const score = computed(() => seoScore(checks.value));
const shareImg = computed(() => props.draft.ogImage || contentStats(props.draft.blocks).imgs[0] || props.draft.hero?.s?.backgroundImage);
const counterCls = (n, min, max) => cn('tabular shrink-0 font-medium', n > max ? 'text-danger' : n < min ? 'text-warning' : 'text-success');
</script>

<template>
    <div>
        <Group title="Address (slug)">
            <Row label="Page address" :hint="lockedPath ? 'This address is fixed by the app.' : 'Changing it keeps the old address working: it redirects here.'">
                <template #default="{ id }">
                    <div class="flex items-center gap-1.5">
                        <span class="shrink-0 text-xs text-muted-foreground">/</span>
                        <Input
                            :id="id"
                            :model-value="draft.path"
                            :disabled="lockedPath"
                            maxlength="120"
                            class="h-8 font-mono text-xs sm:h-8"
                            :invalid="!!pathProblem"
                            @update:model-value="set({ path: $event.toLowerCase().replace(/\s+/g, '-') })"
                            @blur="!lockedPath && set({ path: slugifyPath($event.target.value) })"
                        >
                            <template v-if="lockedPath" #trailing><Lock class="size-3.5 text-muted-foreground" /></template>
                        </Input>
                    </div>
                </template>
            </Row>
            <p v-if="pathProblem" class="text-[11px] text-danger">{{ pathProblem }}</p>
            <Button v-if="!lockedPath" size="sm" variant="outline" class="h-7 px-2 text-xs" @click="set({ path: slugifyPath(plainText(draft.title)) })">Make from page name</Button>
            <div v-if="redirects.length" class="space-y-1">
                <p class="text-[12px] font-medium text-foreground/80">Old addresses that redirect here</p>
                <ul class="space-y-1">
                    <li v-for="r in redirects" :key="r" class="flex items-center justify-between gap-2 rounded-md bg-muted/50 px-2 py-1 font-mono text-[11px]">
                        <span class="truncate">{{ r }}</span>
                        <Button size="sm" variant="ghost" class="h-6 px-2 text-xs" @click="emit('removeRedirect', r)">Remove</Button>
                    </li>
                </ul>
            </div>
        </Group>

        <Group title="Search result">
            <TextField label="Search title" :model-value="draft.seoTitle ?? ''" :maxlength="200" :placeholder="`${plainText(draft.title)} · ${SITE_NAME}`" @update:model-value="set({ seoTitle: $event })">
                <template #hint>
                    <span class="flex justify-between gap-2">
                        <span>Empty = page name + “· TattooMe”.</span>
                        <span :class="counterCls(title.length, SEO_LIMITS.titleMin, SEO_LIMITS.titleMax)">{{ title.length }} / {{ SEO_LIMITS.titleMax }}</span>
                    </span>
                </template>
            </TextField>
            <TextField label="Search description" :model-value="draft.seoDescription ?? ''" :maxlength="500" multiline placeholder="What will people find on this page?" @update:model-value="set({ seoDescription: $event })">
                <template #hint>
                    <span class="flex justify-end gap-2"><span :class="counterCls(desc.length, SEO_LIMITS.descMin, SEO_LIMITS.descMax)">{{ desc.length }} / {{ SEO_LIMITS.descMax }}</span></span>
                </template>
            </TextField>
            <div class="rounded-xl border bg-white p-4 text-left shadow-xs dark:bg-[#202124]">
                <p class="mb-2 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">Google preview</p>
                <div class="flex items-center gap-2">
                    <span class="grid size-7 place-items-center rounded-full bg-[#f1f3f4] dark:bg-[#303134]"><Globe class="size-4 text-[#5f6368]" /></span>
                    <span class="min-w-0 leading-tight">
                        <span class="block text-[14px] text-[#202124] dark:text-[#dadce0]">{{ SITE_NAME }}</span>
                        <span class="block truncate text-[12px] text-[#4d5156] dark:text-[#bdc1c6]">{{ url.replace(/^https?:\/\//, '').replace(/\//g, ' › ') }}</span>
                    </span>
                </div>
                <p class="mt-1.5 line-clamp-1 text-[20px] leading-[1.3] text-[#1a0dab] dark:text-[#99c3ff]">{{ title.length > 62 ? `${title.slice(0, 60)}…` : title }}</p>
                <p class="mt-1 line-clamp-2 text-[14px] leading-[1.58] text-[#4d5156] dark:text-[#bdc1c6]">
                    <template v-if="desc">{{ desc.length > 160 ? `${desc.slice(0, 157)}…` : desc }}</template><i v-else>Google will pick some text from the page.</i>
                </p>
            </div>
        </Group>

        <Group title="Social share card">
            <Row label="Share image" hint="1200×630 works best. Empty = the first picture on the page.">
                <MediaField :model-value="draft.ogImage ?? ''" :page-images="pageImages" compact @update:model-value="set({ ogImage: $event })" />
            </Row>
            <div class="overflow-hidden rounded-xl border bg-card">
                <img v-if="shareImg" :src="media(shareImg)" alt="" class="aspect-[1.91/1] w-full object-cover" />
                <div v-else class="grid aspect-[1.91/1] place-items-center bg-muted text-xs text-muted-foreground">No image</div>
                <div class="border-t bg-muted/40 px-3 py-2">
                    <p class="truncate text-[11px] text-muted-foreground uppercase">{{ url.replace(/^https?:\/\//, '').split('/')[0] }}</p>
                    <p class="line-clamp-1 text-[14px] font-semibold">{{ title }}</p>
                    <p class="line-clamp-1 text-[12px] text-muted-foreground">{{ desc || '—' }}</p>
                </div>
            </div>
        </Group>

        <Group title="Indexing">
            <ToggleField label="Hide from search engines (noindex)" hint="The page stays visible to visitors with the link." :model-value="draft.noindex" @update:model-value="set({ noindex: $event })" />
        </Group>

        <Group :title="`SEO check · ${score}/100`">
            <template #extra><ScoreDot :score="score" /></template>
            <ul class="space-y-2">
                <li v-for="(c, i) in checks" :key="i" class="flex gap-2 text-[12px]">
                    <CheckCircle2 v-if="c.ok === true" class="mt-px size-4 shrink-0 text-success" />
                    <AlertTriangle v-else-if="c.ok === 'warn'" class="mt-px size-4 shrink-0 text-warning" />
                    <XCircle v-else class="mt-px size-4 shrink-0 text-danger" />
                    <span>
                        <span class="font-medium">{{ c.label }}</span>
                        <span v-if="c.hint && c.ok !== true" class="block text-muted-foreground">{{ c.hint }}</span>
                    </span>
                </li>
            </ul>
        </Group>
    </div>
</template>
