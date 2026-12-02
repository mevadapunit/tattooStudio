<script setup>
import { SearchX } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';

/** Laravel's artists/direct-access-page/not-found: the artist left, is on hold, or the link is wrong. */
defineProps({ gone: { type: Boolean, default: true } });
defineEmits(['retry']);
</script>

<template>
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 sm:py-10">
        <div class="card">
            <EmptyState
                :icon="SearchX"
                :title="gone ? 'Artist not found' : 'Couldn\'t load this artist'"
                :body="gone ? 'This artist may no longer be on TattooMe, or the link is mistyped.' : 'Check your connection and try again.'"
            >
                <template #action>
                    <div class="flex flex-wrap justify-center gap-2">
                        <Button v-if="!gone" variant="outline" @click="$emit('retry')">Try again</Button>
                        <Button to="/artist-profile">Browse artists</Button>
                    </div>
                </template>
            </EmptyState>
        </div>
    </div>
</template>
