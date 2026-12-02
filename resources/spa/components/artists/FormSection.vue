<script setup>
/** Numbered form section card with an anchor for the section nav (tattoome-next artist form). */
defineProps({
    id: { type: String, required: true },
    index: { type: Number, default: 0 },
    title: { type: String, required: true },
    description: { type: String, default: null },
    icon: { type: [Object, Function], default: null },
    invalid: Boolean,
});
</script>

<template>
    <section :id="id" :data-section="id" class="scroll-mt-24">
        <div :class="['card stagger overflow-hidden transition-shadow', invalid && 'ring-1 ring-danger/40']" :style="{ '--i': index }">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b px-5 py-4">
                <div class="flex min-w-0 items-start gap-3">
                    <span :class="['grid size-9 shrink-0 place-items-center rounded-lg', invalid ? 'bg-danger-soft text-danger' : 'bg-primary-soft text-primary']">
                        <component :is="icon" v-if="icon" class="size-[18px]" />
                    </span>
                    <div class="min-w-0 space-y-0.5">
                        <h2 class="text-[15px] font-semibold">{{ title }}</h2>
                        <p v-if="description" class="text-[13px] text-muted-foreground">{{ description }}</p>
                    </div>
                </div>
                <slot name="aside" />
            </div>
            <div class="space-y-5 p-5"><slot /></div>
        </div>
    </section>
</template>
