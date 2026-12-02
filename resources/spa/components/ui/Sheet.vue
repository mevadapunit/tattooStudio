<script setup>
import { X } from 'lucide-vue-next';
import { DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';

/** Right slide-over for quick view / edit forms. Slots: default (scrolls), footer. */
const open = defineModel('open', { type: Boolean, default: false });
defineProps({ title: { type: String, default: '' }, description: { type: String, default: null }, wide: Boolean });
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-black/40 backdrop-blur-[2px] data-[state=open]:animate-fade-in" />
            <DialogContent
                :class="[
                    'fixed inset-y-0 right-0 z-50 flex w-full flex-col border-l bg-popover shadow-2xl outline-none data-[state=open]:animate-[sheet-in_0.32s_cubic-bezier(0.2,0.8,0.2,1)]',
                    wide ? 'sm:max-w-2xl' : 'sm:max-w-lg',
                ]"
            >
                <div class="flex shrink-0 items-start justify-between gap-4 border-b px-5 py-4 sm:px-6">
                    <div class="min-w-0 space-y-1">
                        <DialogTitle class="text-lg font-bold">{{ title }}</DialogTitle>
                        <DialogDescription :class="description ? 'text-sm text-muted-foreground' : 'sr-only'">{{ description || title }}</DialogDescription>
                    </div>
                    <DialogClose class="-mr-1 grid size-8 shrink-0 place-items-center rounded-full text-muted-foreground hover:bg-muted" aria-label="Close"><X class="size-4" /></DialogClose>
                </div>
                <div class="scrollbar-pretty min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-5 sm:px-6"><slot /></div>
                <div v-if="$slots.footer" class="flex shrink-0 flex-col-reverse gap-2 border-t px-5 py-4 pb-[max(env(safe-area-inset-bottom),1rem)] sm:flex-row sm:justify-end sm:px-6">
                    <slot name="footer" />
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
