<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { PopoverAnchor, PopoverArrow, PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { icon } from '@/lib/icons';
import { isActive, SECTION_ICON } from './nav';
import NavLink from './NavLink.vue';

/**
 * Collapsed sidebar rail. A titled section becomes one icon with a hover flyout listing its pages;
 * a single page's icon is the link itself. Owns which flyout is open so two never show at once.
 */
const props = defineProps({ sections: { type: Array, required: true }, root: { type: String, required: true } });
const route = useRoute();
const openKey = ref(null);
let timer = null;
const clear = () => timer && clearTimeout(timer);

function hover(key, entering) {
    clear();
    if (entering) {
        if (openKey.value) openKey.value = key;
        else timer = setTimeout(() => (openKey.value = key), 60);
    } else {
        timer = setTimeout(() => openKey.value === key && (openKey.value = null), 140);
    }
}
onBeforeUnmount(clear);
watch(() => route.path, () => (openKey.value = null));

const entries = computed(() =>
    props.sections.flatMap((s, i) =>
        s.title && s.items.length > 1 ? [{ key: `s${i}`, section: s }] : s.items.map((item) => ({ key: item.to || item.href, section: { items: [item] } })),
    ),
);

const sectionActive = (s) => s.items.some((i) => i.to && isActive(route.path, i.to, props.root));
const sectionIcon = (s) => icon(s.title ? SECTION_ICON[s.title] ?? s.items[0].icon : s.items[0].icon);
const iconClass = (s, key) => [
    'relative grid size-10 place-items-center rounded-xl outline-none transition-colors focus-visible:ring-[3px] focus-visible:ring-primary/25',
    sectionActive(s) ? 'nav-active text-primary' : 'text-muted-foreground hover:bg-foreground/[0.06] hover:text-foreground',
    openKey.value === key && !sectionActive(s) && 'bg-foreground/[0.06] text-foreground',
];
</script>

<template>
    <nav class="flex flex-col items-center gap-1.5" aria-label="Main">
        <PopoverRoot
            v-for="{ key, section } in entries"
            :key="key"
            :open="openKey === key"
            @update:open="(v) => (openKey = v ? key : openKey === key ? null : openKey)"
        >
            <PopoverAnchor v-if="!section.title" as-child>
                <component
                    :is="section.items[0].to ? RouterLink : 'a'"
                    :to="section.items[0].to || undefined"
                    :href="section.items[0].href || undefined"
                    :aria-label="section.items[0].label"
                    :class="iconClass(section, key)"
                    @mouseenter="hover(key, true)"
                    @mouseleave="hover(key, false)"
                >
                    <component :is="sectionIcon(section)" class="size-[18px]" />
                    <span v-if="sectionActive(section)" class="absolute -left-2 bottom-2 top-2 w-[3px] rounded-full bg-primary" aria-hidden="true" />
                </component>
            </PopoverAnchor>
            <PopoverTrigger v-else :aria-label="section.title" :class="iconClass(section, key)" @mouseenter="hover(key, true)" @mouseleave="hover(key, false)">
                <component :is="sectionIcon(section)" class="size-[18px]" />
                <span v-if="sectionActive(section)" class="absolute -left-2 bottom-2 top-2 w-[3px] rounded-full bg-primary" aria-hidden="true" />
            </PopoverTrigger>
            <PopoverPortal>
                <PopoverContent
                    side="right"
                    :align="section.title ? 'start' : 'center'"
                    :side-offset="14"
                    :collision-padding="12"
                    :class="['popover-surface', section.title ? 'w-56 p-1.5' : 'w-48 p-1']"
                    @mouseenter="hover(key, true)"
                    @mouseleave="hover(key, false)"
                    @open-auto-focus.prevent
                    @close-auto-focus.prevent
                >
                    <p v-if="section.title" class="px-2.5 pb-1.5 pt-1 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">{{ section.title }}</p>
                    <div class="space-y-0.5">
                        <NavLink v-for="item in section.items" :key="item.to || item.href" :item="item" :root="root" @navigate="openKey = null" />
                    </div>
                    <PopoverArrow class="fill-popover" :width="10" :height="5" />
                </PopoverContent>
            </PopoverPortal>
        </PopoverRoot>
    </nav>
</template>
