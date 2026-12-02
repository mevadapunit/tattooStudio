<script setup>
import { MoreHorizontal } from 'lucide-vue-next';
import { DropdownMenuContent, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui';

/** "⋯" menu for a row or card. Put <MenuItem>s and <MenuSeparator /> inside. */
defineProps({ label: { type: String, default: 'Actions' }, align: { type: String, default: 'end' } });
</script>

<template>
    <DropdownMenuRoot :modal="false">
        <DropdownMenuTrigger as-child>
            <slot name="trigger">
                <button type="button" :aria-label="label" class="grid size-8 place-items-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground data-[state=open]:bg-muted">
                    <MoreHorizontal class="size-4" />
                </button>
            </slot>
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent :align="align" :side-offset="6" :collision-padding="12" class="popover-surface min-w-48 p-1"><slot /></DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
