<script setup>
import { cn } from '@/lib/utils';

/** Input with a fixed prefix in front ("https://www.facebook.com/" + handle), like Laravel's input-group. */
defineOptions({ inheritAttrs: false });
const model = defineModel({ type: String, default: '' });
defineProps({ invalid: Boolean, class: { type: String, default: '' } });
</script>

<template>
    <div
        :class="
            cn(
                'flex min-w-0 overflow-hidden rounded-lg border border-input bg-card shadow-xs transition-[border-color,box-shadow] focus-within:border-primary focus-within:ring-[3px] focus-within:ring-primary/15',
                invalid && 'border-danger',
            )
        "
    >
        <span class="flex shrink-0 items-center border-r bg-muted/60 px-2.5 text-xs text-muted-foreground"><slot /></span>
        <input
            v-bind="$attrs"
            v-model="model"
            :aria-invalid="invalid || undefined"
            autocapitalize="none"
            spellcheck="false"
            :class="cn('h-10 min-w-0 flex-1 bg-transparent px-3 text-base outline-none placeholder:text-muted-foreground/70 sm:h-9 sm:text-sm', $props.class)"
        />
    </div>
</template>
