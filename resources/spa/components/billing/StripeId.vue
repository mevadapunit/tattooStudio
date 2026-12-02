<script setup>
import { Copy } from 'lucide-vue-next';
import { toast } from '@/lib/toast';
import Tooltip from '@/components/ui/Tooltip.vue';

/** Stripe id in mono; click copies it. */
const props = defineProps({ id: { type: String, default: null } });
async function copy() {
    try {
        await navigator.clipboard.writeText(props.id);
        toast.success('Copied');
    } catch {
        toast.error("Couldn't copy");
    }
}
</script>

<template>
    <Tooltip v-if="id" content="Copy">
        <button type="button" class="group inline-flex max-w-44 items-center gap-1 truncate rounded font-mono text-[11px] text-muted-foreground hover:text-foreground" @click.stop="copy">
            <span class="truncate">{{ id }}</span>
            <Copy class="size-3 shrink-0 opacity-0 group-hover:opacity-100" />
        </button>
    </Tooltip>
    <span v-else class="text-muted-foreground">—</span>
</template>
