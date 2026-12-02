<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { ChevronDown } from 'lucide-vue-next';

/**
 * Tour contents with scroll tracking: a sticky side list on desktop, a compact sticky bar under the
 * site header on phones that opens the same list. The current stop is the last one whose top passed
 * the header. items: [{ id, label }]
 */
const props = defineProps({ items: { type: Array, required: true } });
const active = ref(0);
const open = ref(false);
const pct = computed(() => Math.round((active.value / Math.max(1, props.items.length - 1)) * 100));

let frame = 0;
function update() {
    frame = 0;
    let current = 0;
    props.items.forEach((it, i) => {
        const el = document.getElementById(it.id);
        if (el && el.getBoundingClientRect().top <= 140) current = i;
    });
    // At the very bottom the last stop may never reach the top: count it as reached.
    if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 80) current = props.items.length - 1;
    active.value = current;
}
const onScroll = () => {
    if (!frame) frame = requestAnimationFrame(update);
};
onMounted(() => {
    update();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
});
onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    window.removeEventListener('resize', onScroll);
    if (frame) cancelAnimationFrame(frame);
});
const num = (i) => String(i).padStart(2, '0');
</script>

<template>
    <!-- Phones / tablets: compact bar under the site header. -->
    <div class="sticky top-16 z-20 -mx-4 mb-6 border-b bg-background/95 backdrop-blur-xl sm:-mx-6 lg:hidden">
        <button type="button" :aria-expanded="open" class="flex w-full items-center gap-3 px-4 py-2.5 text-left sm:px-6" @click="open = !open">
            <span class="tabular grid size-5 shrink-0 place-items-center rounded-full bg-primary text-[10px] font-semibold text-primary-foreground">{{ num(active) }}</span>
            <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ items[active]?.label }}</span>
            <span class="tabular shrink-0 text-xs text-muted-foreground">{{ pct }}%</span>
            <ChevronDown :class="['size-4 shrink-0 text-muted-foreground transition-transform', open && 'rotate-180']" />
        </button>
        <nav v-if="open" aria-label="Tour guide" class="scrollbar-pretty max-h-[60dvh] animate-fade-in overflow-y-auto border-t px-2 py-2 sm:px-4">
            <ol class="space-y-0.5">
                <li v-for="(it, i) in items" :key="it.id">
                    <a
                        :href="`#${it.id}`"
                        :aria-current="i === active ? 'location' : undefined"
                        :class="['flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-[13px] transition-colors', i === active ? 'nav-active font-medium text-foreground' : 'text-muted-foreground hover:bg-muted hover:text-foreground']"
                        @click="open = false"
                    >
                        <span :class="['tabular grid size-5 shrink-0 place-items-center rounded-full text-[10px] font-semibold', i === active ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground']">{{ num(i) }}</span>
                        {{ it.label }}
                    </a>
                </li>
            </ol>
        </nav>
        <div class="h-1 overflow-hidden bg-muted" aria-hidden="true">
            <div class="h-full rounded-full bg-primary transition-[width] duration-300" :style="{ width: `${pct}%` }" />
        </div>
    </div>

    <!-- Desktop: sticky side list. -->
    <aside class="hidden lg:block">
        <nav aria-label="Tour guide" class="card sticky top-24 p-3">
            <div class="px-2.5 pb-3 pt-1">
                <p class="text-sm font-semibold">Tour guide</p>
                <p class="tabular mt-0.5 text-xs text-muted-foreground">Progress · <b class="font-semibold text-foreground">{{ pct }}%</b></p>
                <div class="mt-2.5 h-1 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                    <div class="h-full rounded-full bg-primary transition-[width] duration-300" :style="{ width: `${pct}%` }" />
                </div>
            </div>
            <ol class="space-y-0.5">
                <li v-for="(it, i) in items" :key="it.id">
                    <a
                        :href="`#${it.id}`"
                        :aria-current="i === active ? 'location' : undefined"
                        :class="['flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-[13px] transition-colors', i === active ? 'nav-active font-medium text-foreground' : 'text-muted-foreground hover:bg-muted hover:text-foreground']"
                    >
                        <span :class="['tabular grid size-5 shrink-0 place-items-center rounded-full text-[10px] font-semibold', i === active ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground']">{{ num(i) }}</span>
                        {{ it.label }}
                    </a>
                </li>
            </ol>
        </nav>
    </aside>
</template>
