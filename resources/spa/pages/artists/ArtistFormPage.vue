<script setup>
import { artistsBase } from '@/lib/artists/options';
import ArtistForm from '@/components/artists/form/ArtistForm.vue';

/** Admin / Sales › Create artist (/…/artists/new) and Edit artist (/…/artists/:id/edit). */
const props = defineProps({ id: { type: String, default: null } });
</script>

<template>
    <ArtistForm :key="props.id ?? 'new'" :mode="props.id ? 'edit' : 'create'" :artist-id="props.id" :base="artistsBase()" />
</template>
