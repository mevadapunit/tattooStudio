<script setup>
import Button from '@/components/ui/Button.vue';

/** "Load more" (Laravel's paging on every public list) with the running count. noun: [one, many]. */
defineProps({ shown: Number, total: Number, noun: { type: Array, default: () => ['item', 'items'] }, hasMore: Boolean, loading: Boolean });
defineEmits(['more']);
</script>

<template>
    <div class="mt-6 flex flex-col items-center gap-2">
        <p class="text-[13px] text-muted-foreground">
            Showing <span class="tabular font-medium text-foreground">{{ shown.toLocaleString() }}</span> of
            <span class="tabular font-medium text-foreground">{{ total.toLocaleString() }}</span> {{ total === 1 ? noun[0] : noun[1] }}
        </p>
        <Button v-if="hasMore" variant="outline" class="min-w-40" :loading="loading" loading-text="Loading" @click="$emit('more')">Load more</Button>
    </div>
</template>
