<script setup>
import { TabsContent, TabsIndicator, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';

/**
 * Underlined tabs. tabs: [{ value, label, count? }]; content goes in slots named after each value.
 *   <Tabs v-model="tab" :tabs="[{ value: 'details', label: 'Details' }]"><template #details>…</template></Tabs>
 */
const model = defineModel({ type: String, default: undefined });
const props = defineProps({ tabs: { type: Array, required: true } });
if (model.value === undefined) model.value = props.tabs[0]?.value;
</script>

<template>
    <TabsRoot v-model="model">
        <TabsList class="scrollbar-pretty relative mb-5 flex gap-1 overflow-x-auto border-b">
            <TabsTrigger
                v-for="t in tabs"
                :key="t.value"
                :value="t.value"
                class="relative inline-flex h-10 shrink-0 items-center gap-1.5 px-3 text-[13px] font-medium text-muted-foreground transition-colors hover:text-foreground data-[state=active]:text-foreground"
            >
                {{ t.label }}
                <span v-if="t.count != null" class="tabular rounded bg-muted px-1 text-[11px] text-muted-foreground">{{ t.count }}</span>
            </TabsTrigger>
            <TabsIndicator class="absolute bottom-0 left-0 h-0.5 w-[var(--reka-tabs-indicator-size)] translate-x-[var(--reka-tabs-indicator-position)] rounded-full bg-primary transition-[width,transform] duration-300" />
        </TabsList>
        <TabsContent v-for="t in tabs" :key="t.value" :value="t.value" class="animate-fade-in outline-none">
            <slot :name="t.value" />
        </TabsContent>
    </TabsRoot>
</template>
