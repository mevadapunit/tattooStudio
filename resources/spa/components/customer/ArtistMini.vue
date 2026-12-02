<script setup>
import UserAvatar from '@/components/ui/UserAvatar.vue';

defineProps({ artist: { type: Object, default: null }, sub: { type: String, default: null } });
</script>

<template>
    <div v-if="artist" class="flex min-w-0 items-center gap-2.5">
        <UserAvatar :name="artist.name" :src="artist.avatarUrl" class="size-8 ring-0" />
        <div class="min-w-0">
            <p class="truncate font-medium">{{ artist.name }}</p>
            <p class="truncate text-xs text-muted-foreground">{{ sub ?? artist.shopName ?? `@${artist.username}` }}</p>
        </div>
    </div>
    <span v-else class="text-muted-foreground">—</span>
</template>
