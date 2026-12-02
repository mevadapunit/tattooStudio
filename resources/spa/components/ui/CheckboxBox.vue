<script setup>
import { Check } from 'lucide-vue-next';
import { CheckboxIndicator, CheckboxRoot } from 'reka-ui';
import { cn } from '@/lib/utils';

/** Bare checkbox square (tattoome-next ui/switch Checkbox). v-model: true | false | 'indeterminate'. */
const model = defineModel({ type: [Boolean, String], default: false });
const props = defineProps({ class: { type: [String, Array, Object], default: null } });
</script>

<template>
    <CheckboxRoot
        v-model="model"
        :class="
            cn(
                'grid size-4 shrink-0 place-items-center rounded-[5px] border border-input bg-card shadow-xs transition-colors data-[state=checked]:border-primary data-[state=checked]:bg-primary data-[state=indeterminate]:border-primary data-[state=indeterminate]:bg-primary',
                props.class,
            )
        "
    >
        <CheckboxIndicator class="text-primary-foreground">
            <span v-if="model === 'indeterminate'" class="block h-0.5 w-2 rounded bg-current" />
            <Check v-else class="size-3" :stroke-width="3" />
        </CheckboxIndicator>
    </CheckboxRoot>
</template>
