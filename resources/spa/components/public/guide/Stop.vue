<script setup>
/** One tour stop: numbered kicker, title and body. Its id is the in-page anchor. */
defineProps({ id: { type: String, required: true }, n: { type: [Number, String], required: true }, kicker: String, title: String });
</script>

<template>
    <section :id="id" :aria-labelledby="`${id}-title`" class="card scroll-mt-32 space-y-5 p-5 sm:p-8 lg:scroll-mt-24">
        <div class="space-y-2">
            <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                <span class="tabular grid h-6 min-w-8 place-items-center rounded-md bg-primary px-1.5 text-[11px] text-primary-foreground">{{ String(n).padStart(2, '0') }}</span>
                {{ kicker }}
            </p>
            <h2 :id="`${id}-title`" class="text-xl font-semibold tracking-tight sm:text-2xl">{{ title }}</h2>
        </div>
        <slot />
    </section>
</template>
