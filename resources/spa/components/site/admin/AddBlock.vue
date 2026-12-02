<script setup>
import { computed, ref } from 'vue';
import { Plus } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { BLOCK_LABEL, NEW_BLOCKS } from '@/lib/site/editor-model';
import Button from '@/components/ui/Button.vue';
import Popover from '@/components/ui/Popover.vue';

const props = defineProps({ label: { type: String, required: true }, compact: Boolean, only: { type: Array, default: null } });
const emit = defineEmits(['add']);
const open = ref(false);
const options = computed(() => (props.only ? props.only.map((t) => ({ t, label: BLOCK_LABEL[t], hint: '' })) : NEW_BLOCKS));
const pick = (t) => {
    emit('add', t);
    open.value = false;
};
</script>

<template>
    <Button v-if="only?.length === 1" variant="ghost" size="sm" class="h-7 px-2 text-xs text-muted-foreground" @click="emit('add', only[0])"><Plus /> {{ label }}</Button>
    <Popover v-else v-model:open="open">
        <template #trigger>
            <Button :variant="compact ? 'ghost' : 'outline'" size="sm" :class="cn('h-7 px-2 text-xs', compact ? 'text-muted-foreground' : 'w-full')"><Plus /> {{ label }}</Button>
        </template>
        <div class="grid w-72 grid-cols-2 gap-1 p-1">
            <button v-for="o in options" :key="o.t" type="button" class="rounded-md px-2 py-1.5 text-left hover:bg-muted" @click="pick(o.t)">
                <span class="block text-[13px] font-medium">{{ o.label }}</span>
                <span v-if="o.hint" class="block text-[11px] leading-tight text-muted-foreground">{{ o.hint }}</span>
            </button>
        </div>
    </Popover>
</template>
