<script setup>
import { computed } from 'vue';
import { Check, ChevronDown } from 'lucide-vue-next';
import { SelectContent, SelectIcon, SelectItem, SelectItemIndicator, SelectItemText, SelectPortal, SelectRoot, SelectTrigger, SelectValue, SelectViewport } from 'reka-ui';
import { cn } from '@/lib/utils';

/**
 * Styled select (tattoome-next ui/select), used instead of the browser's dropdown.
 * options: [{ value, label, hint?, disabled? }]. An option with value "" (e.g. "All states") is
 * selectable; without one, "" shows the placeholder. v-model is a string.
 */
const model = defineModel({ type: [String, Number, null], default: '' });
const props = defineProps({
    options: { type: Array, required: true },
    placeholder: { type: String, default: 'Select…' },
    size: { type: String, default: 'md' },
    alwaysDown: Boolean,
    disabled: Boolean,
    invalid: Boolean,
    id: { type: String, default: null },
    class: { type: [String, Array, Object], default: null },
});
const emit = defineEmits(['blur']);
const EMPTY = '__empty__';
const hasEmpty = computed(() => props.options.some((o) => o.value === '' || o.value === null));
const inner = computed({
    get: () => (model.value !== '' && model.value !== null && model.value !== undefined ? String(model.value) : hasEmpty.value ? EMPTY : undefined),
    set: (v) => (model.value = v === EMPTY ? '' : v),
});
</script>

<template>
    <SelectRoot v-model="inner" :disabled="disabled" @update:open="(o) => !o && emit('blur')">
        <SelectTrigger
            :id="id"
            :aria-invalid="invalid || undefined"
            :class="
                cn(
                    'inline-flex w-full items-center justify-between gap-2 rounded-lg border border-input bg-card px-3 text-left shadow-xs outline-none transition-[border-color,box-shadow] hover:border-foreground/25 focus:border-primary focus:ring-[3px] focus:ring-primary/15 disabled:opacity-60 aria-[invalid=true]:border-danger data-[placeholder]:text-muted-foreground/80',
                    size === 'sm' ? 'h-8 text-[13px]' : 'h-10 text-base sm:h-9 sm:text-sm',
                    props.class,
                )
            "
        >
            <span class="truncate"><SelectValue :placeholder="placeholder" /></span>
            <SelectIcon><ChevronDown class="size-4 text-muted-foreground" /></SelectIcon>
        </SelectTrigger>
        <SelectPortal>
            <SelectContent
                position="popper"
                side="bottom"
                :avoid-collisions="!alwaysDown"
                :side-offset="6"
                :collision-padding="12"
                :class="cn('popover-surface min-w-[var(--reka-select-trigger-width)] overflow-hidden', alwaysDown ? 'max-h-52' : 'max-h-[min(var(--reka-select-content-available-height),22rem)]')"
            >
                <SelectViewport class="p-1">
                    <SelectItem
                        v-for="o in options"
                        :key="o.value === '' || o.value === null ? EMPTY : o.value"
                        :value="o.value === '' || o.value === null ? EMPTY : String(o.value)"
                        :disabled="o.disabled"
                        class="relative flex h-8 cursor-pointer select-none items-center gap-2 rounded-md pl-2 pr-8 text-[13px] outline-none data-[highlighted]:bg-muted data-[state=checked]:font-medium data-[disabled]:cursor-default data-[disabled]:opacity-40"
                    >
                        <SelectItemText>{{ o.label }}</SelectItemText>
                        <span v-if="o.hint" class="ml-auto text-xs text-muted-foreground">{{ o.hint }}</span>
                        <SelectItemIndicator class="absolute right-2"><Check class="size-4 text-primary" /></SelectItemIndicator>
                    </SelectItem>
                </SelectViewport>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>
