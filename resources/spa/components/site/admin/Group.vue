<script setup>
import { ref } from 'vue';
import { ChevronDown } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

/** Collapsible group of settings in the editor panel. */
const props = defineProps({ title: { type: String, required: true }, defaultOpen: { type: Boolean, default: true } });
const open = ref(props.defaultOpen);
</script>

<template>
    <section class="border-b last:border-b-0">
        <div class="flex items-center gap-2 px-4">
            <button type="button" class="flex flex-1 items-center gap-2 py-3 text-left text-[13px] font-semibold" :aria-expanded="open" @click="open = !open">
                <ChevronDown :class="cn('size-4 text-muted-foreground transition-transform', !open && '-rotate-90')" />
                {{ title }}
            </button>
            <slot name="extra" />
        </div>
        <div v-if="open" class="space-y-3 px-4 pb-4"><slot /></div>
    </section>
</template>
