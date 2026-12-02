<script setup>
import NavLink from './NavLink.vue';

defineProps({ sections: { type: Array, required: true }, root: { type: String, required: true } });
const emit = defineEmits(['navigate']);
</script>

<template>
    <nav class="space-y-4" aria-label="Main">
        <div v-for="(s, i) in sections" :key="i" class="space-y-0.5">
            <p v-if="s.title" class="px-2.5 pb-1.5 text-[10.5px] font-semibold uppercase tracking-[0.08em] text-muted-foreground/75">{{ s.title }}</p>
            <NavLink v-for="item in s.items" :key="item.to || item.href" :item="item" :root="root" @navigate="emit('navigate')" />
        </div>
    </nav>
</template>
