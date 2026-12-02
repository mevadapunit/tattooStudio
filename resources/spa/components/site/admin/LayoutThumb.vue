<script setup>
import { Play, Quote } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

/** Small drawing of a layout: grey bars for text, tinted boxes for pictures. */
const props = defineProps({ thumb: { type: Object, required: true } });
const BG = { plain: 'bg-muted/40', dark: 'bg-neutral-800', photo: 'bg-gradient-to-br from-slate-500 via-slate-700 to-neutral-900', tint: 'bg-muted' };
const BIG = new Set(['img', 'video', 'play', 'card', 'text', 'icon']);
const dark = props.thumb.bg === 'dark' || props.thumb.bg === 'photo';
const bar = dark ? 'bg-white/75' : 'bg-foreground/30';
const soft = dark ? 'bg-white/45' : 'bg-foreground/15';
const flex = (c) => ({ flex: `${c.w ?? 1} 1 0` });
</script>

<template>
    <div aria-hidden="true" :class="cn('flex aspect-[16/10] flex-col gap-1.5 overflow-hidden rounded-lg border p-2.5', BG[thumb.bg ?? 'plain'], thumb.center && 'justify-center')">
        <div v-for="(r, i) in thumb.rows" :key="i" class="flex min-h-0 gap-1.5" :style="{ flex: r.some((c) => BIG.has(c.k)) ? '1 1 0' : '0 0 auto' }">
            <template v-for="(c, j) in r" :key="j">
                <div v-if="c.k === 'head'" :style="flex(c)" class="flex justify-center"><span :class="cn('h-2 w-1/2 rounded-sm', bar)" /></div>
                <div v-else-if="c.k === 'text'" :style="flex(c)" class="flex flex-col justify-center gap-1">
                    <span :class="cn('h-1.5 w-2/3 rounded-sm', bar)" /><span :class="cn('h-1 w-full rounded-sm', soft)" /><span :class="cn('h-1 w-11/12 rounded-sm', soft)" /><span :class="cn('h-1 w-4/5 rounded-sm', soft)" />
                </div>
                <div v-else-if="c.k === 'btn'" :style="flex(c)" class="flex justify-center"><span :class="cn('h-2.5 w-1/4 rounded-sm', dark ? 'bg-white' : 'bg-primary/70')" /></div>
                <div v-else-if="c.k === 'img'" :style="flex(c)" class="min-h-4 rounded-sm bg-primary/25 ring-1 ring-primary/30 ring-inset" />
                <div v-else-if="c.k === 'video' || c.k === 'play'" :style="flex(c)" class="grid min-h-4 place-items-center rounded-sm bg-neutral-700"><Play class="size-3.5 fill-white text-white" /></div>
                <div v-else-if="c.k === 'card'" :style="flex(c)" class="flex flex-col gap-1 rounded-sm bg-card p-1 shadow-sm">
                    <span class="min-h-3 flex-1 rounded-[2px] bg-primary/25" /><span :class="cn('h-1.5 w-2/3 rounded-sm', bar)" /><span :class="cn('h-1 w-full rounded-sm', soft)" />
                </div>
                <div v-else-if="c.k === 'icon'" :style="flex(c)" class="flex flex-col items-center justify-center gap-1">
                    <span class="size-4 rounded-full bg-primary/30" /><span :class="cn('h-1 w-3/4 rounded-sm', soft)" /><span :class="cn('h-1 w-1/2 rounded-sm', soft)" />
                </div>
                <div v-else-if="c.k === 'line'" :style="flex(c)" class="flex items-center justify-center"><span :class="cn('h-px w-3/4', bar)" /></div>
                <div v-else-if="c.k === 'quote'" :style="flex(c)" class="flex flex-col items-center gap-1">
                    <Quote :class="cn('size-3.5', dark ? 'text-white/80' : 'text-foreground/40')" /><span :class="cn('h-1.5 w-5/6 rounded-sm', bar)" /><span :class="cn('h-1.5 w-2/3 rounded-sm', bar)" />
                </div>
                <div v-else-if="c.k === 'faq'" :style="flex(c)" :class="cn('flex h-3 items-center justify-between rounded-sm px-1', dark ? 'bg-white/20' : 'bg-foreground/10')">
                    <span :class="cn('h-1 w-1/2 rounded-sm', bar)" /><span :class="cn('h-1 w-1 rounded-sm', bar)" />
                </div>
                <div v-else :style="flex(c)" />
            </template>
        </div>
    </div>
</template>
