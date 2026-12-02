<script setup>
import UserAvatar from '@/components/ui/UserAvatar.vue';

defineProps({ artist: { type: Object, default: null } });
</script>

<template>
    <span v-if="artist" class="flex min-w-0 items-center gap-2">
        <UserAvatar :name="artist.name" :src="artist.avatarUrl" class="size-6 ring-0" />
        <span class="min-w-0 text-left">
            <span class="block truncate text-[13px] font-medium">{{ artist.name }}</span>
            <span class="block truncate text-xs text-muted-foreground">@{{ artist.username }}</span>
        </span>
    </span>
    <span v-else class="text-muted-foreground">—</span>
</template>
