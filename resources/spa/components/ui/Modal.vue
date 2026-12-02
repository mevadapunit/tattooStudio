<script setup>
import { X } from 'lucide-vue-next';
import { DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';

/** Bottom sheet on phones, centred dialog from sm up. */
const open = defineModel('open', { type: Boolean, default: false });
defineProps({ title: { type: String, default: '' }, description: { type: String, default: null } });
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-black/45 backdrop-blur-[2px] data-[state=open]:animate-fade-in" />
            <DialogContent
                class="fixed inset-x-0 bottom-0 z-50 flex max-h-[92dvh] flex-col rounded-t-2xl border bg-popover shadow-2xl outline-none data-[state=open]:animate-rise sm:inset-x-auto sm:bottom-auto sm:left-1/2 sm:top-1/2 sm:max-h-[min(88dvh,56rem)] sm:w-[calc(100vw-2rem)] sm:max-w-md sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-2xl"
            >
                <div class="shrink-0 px-5 pt-3 sm:px-6 sm:pt-6">
                    <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-muted sm:hidden" aria-hidden="true" />
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 space-y-1">
                            <DialogTitle class="break-words text-lg font-bold">{{ title }}</DialogTitle>
                            <DialogDescription :class="description ? 'text-sm text-muted-foreground' : 'sr-only'">{{ description || title }}</DialogDescription>
                        </div>
                        <DialogClose class="-mr-1 -mt-1 grid size-8 shrink-0 place-items-center rounded-full text-muted-foreground hover:bg-muted" aria-label="Close">
                            <X class="size-4" />
                        </DialogClose>
                    </div>
                </div>
                <div v-if="$slots.default" class="scrollbar-pretty min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 pb-1 pt-5 sm:px-6"><slot /></div>
                <div v-if="$slots.footer" class="flex shrink-0 flex-col-reverse gap-2 px-5 pb-[max(env(safe-area-inset-bottom),1.25rem)] pt-5 sm:flex-row sm:flex-wrap sm:justify-end sm:px-6 sm:pb-6">
                    <slot name="footer" />
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
