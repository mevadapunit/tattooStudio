<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { ArrowLeft, Printer } from 'lucide-vue-next';
import { asset } from '@/lib/utils';
import Button from '@/components/ui/Button.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/**
 * Print-optimised document page: a paper sheet in the panel with a toolbar; printing outputs only
 * the sheet (light paper, repeated table headers, watermark, page numbers + generated date).
 */
const props = defineProps({ title: { type: String, required: true }, backTo: { type: String, required: true }, backLabel: { type: String, required: true }, landscape: Boolean, loading: Boolean, autoPrint: Boolean });
const generated = ref('');
onMounted(() => (generated.value = new Date().toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' })));
let printed = false;
watch(
    () => [props.autoPrint, props.loading],
    ([auto, loading]) => {
        if (!auto || loading || printed) return;
        printed = true;
        setTimeout(() => window.print(), 400);
    },
    { immediate: true },
);
const print = () => window.print();
const logo = asset('spa/brand/logo-ink.png');
const css = computed(() => {
    const margin = 'font: 7.5pt/1.2 ui-sans-serif, system-ui, sans-serif; color: #71717a;';
    const l = props.landscape;
    return `@media print {
  @page { size: ${l ? 'letter landscape' : 'letter portrait'}; margin: 12mm 12mm 14mm;
    @bottom-left { content: "TattooMe · tattoome.net"; ${margin} }
    @bottom-center { content: ${JSON.stringify(generated.value ? `Generated ${generated.value}` : '')}; ${margin} }
    @bottom-right { content: "Page " counter(page) " of " counter(pages); ${margin} } }
  html { color-scheme: light !important; background: white !important; }
  body { background: transparent !important; }
  body * { visibility: hidden !important; }
  body *:has(.money-print) { position: static !important; transform: none !important; animation: none !important; }
  .money-print, .money-print *, .print-watermark, .print-watermark * { visibility: visible !important; }
  .money-print { position: absolute; inset: 0 auto auto 0; width: 100%; max-width: none !important; box-shadow: none !important; border: 0 !important; border-radius: 0 !important; padding: 0 !important; overflow: visible !important; background: transparent !important; color: black !important; font-size: 10pt; --foreground: #111; --muted-foreground: #555; --card: #fff; --muted: #f4f4f5; --border: #d4d4d8; --primary-soft: #e8efff; --danger: #c81e1e; --success: #0f7a5f; }
  .money-print .print-logo-ink { display: block !important; } .money-print .print-logo-paper { display: none !important; }
  .print-watermark { display: flex !important; }
  .money-print table { font-size: ${l ? '8pt' : '9pt'}; }
  .money-print th { white-space: nowrap !important; font-size: ${l ? '6.5pt' : '7.5pt'} !important; }
  .money-print th, .money-print td { padding: 3px 4px !important; }
  .money-print .print-muted { color: #555 !important; }
  .money-print thead { display: table-header-group; } .money-print tfoot { display: table-row-group; }
  .money-print tr, .money-print header, .money-print section, .money-print footer { break-inside: avoid; }
  .no-print { display: none !important; }
  * { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }`;
});
</script>

<template>
    <div>
        <component :is="'style'">{{ css }}</component>
        <div class="no-print mb-4 flex flex-wrap items-center justify-between gap-2 animate-page">
            <RouterLink :to="backTo" class="inline-flex items-center gap-1 text-[13px] font-medium text-muted-foreground hover:text-foreground"><ArrowLeft class="size-3.5" /> {{ backLabel }}</RouterLink>
            <div class="flex flex-wrap items-center gap-2">
                <slot name="actions" />
                <Button size="sm" :disabled="loading" @click="print"><Printer /> Print</Button>
            </div>
        </div>
        <article :aria-label="title" :class="['money-print card mx-auto overflow-x-auto bg-card p-6 sm:p-10', landscape ? 'max-w-6xl' : 'max-w-3xl']">
            <div v-if="loading" class="space-y-4"><Skeleton class="h-10 w-48" /><Skeleton class="h-4 w-72" /><Skeleton class="h-48" /><Skeleton class="h-24" /></div>
            <slot v-else />
        </article>
        <Teleport to="body">
            <div aria-hidden="true" class="print-watermark pointer-events-none fixed inset-0 -z-10 hidden items-center justify-center">
                <img :src="logo" alt="" width="896" height="143" :class="['h-auto opacity-[0.07]', landscape ? 'w-[78%] -rotate-[28deg]' : 'w-[88%] -rotate-[45deg]']" />
            </div>
        </Teleport>
    </div>
</template>
