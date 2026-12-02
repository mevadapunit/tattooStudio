<script setup>
import { Search, X } from 'lucide-vue-next';

const model = defineModel({ type: String, default: '' });
defineProps({ placeholder: { type: String, default: 'Search…' } });
</script>

<template>
    <div class="relative w-full sm:max-w-xs">
        <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
        <input
            v-model="model"
            type="search"
            :placeholder="placeholder"
            :aria-label="placeholder"
            maxlength="100"
            class="h-9 w-full rounded-lg border border-input bg-card pl-9 pr-9 text-sm shadow-xs outline-none transition-[border-color,box-shadow] placeholder:text-muted-foreground/70 hover:border-foreground/25 focus:border-primary focus:ring-[3px] focus:ring-primary/15 [&::-webkit-search-cancel-button]:hidden"
        />
        <button v-if="model" type="button" class="absolute right-1.5 top-1/2 grid size-6 -translate-y-1/2 place-items-center rounded-md text-muted-foreground hover:bg-muted" aria-label="Clear search" @click="model = ''">
            <X class="size-3.5" />
        </button>
    </div>
</template>
