<script setup>
import { RouterLink } from 'vue-router';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/** Avatar + name + email, linking to the artist's subscription page. */
defineProps({ artist: { type: Object, default: null } });
</script>

<template>
    <RouterLink v-if="artist" :to="`/admin/subscriptions/${artist.id}`" class="flex min-w-0 items-center gap-2.5" @click.stop>
        <UserAvatar :name="artist.name" :src="artist.avatarUrl" class="size-7" />
        <span class="min-w-0">
            <span class="block truncate font-medium hover:underline">{{ artist.name }}</span>
            <span class="block truncate text-xs text-muted-foreground">{{ artist.email }}</span>
        </span>
    </RouterLink>
    <span v-else class="text-muted-foreground">Deleted artist</span>
</template>
