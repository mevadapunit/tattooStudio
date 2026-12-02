<script setup>
import { ref, watch } from 'vue';
import { api } from '@/lib/api';
import Combobox from './Combobox.vue';

/** Searchable artist picker over every artist in the caller's scope (admin / sales). */
const model = defineModel({ type: Number, default: null });
const props = defineProps({ placeholder: { type: String, default: 'Choose an artist' }, allLabel: { type: String, default: null }, clearable: Boolean, invalid: Boolean, size: { type: String, default: 'md' }, id: { type: String, default: null } });
const emit = defineEmits(['select']);
const name = ref(null);
watch(
    model,
    async (id) => {
        if (!id) return (name.value = null);
        if (name.value && name.value.id === id) return;
        const rows = await api.get('/money/payments/artists', { id }).catch(() => []);
        name.value = rows[0] ? { id, label: rows[0].name } : null;
    },
    { immediate: true },
);
const search = async (q) => (await api.get('/money/payments/artists', { q: q || undefined })).map((a) => ({ id: a.id, label: a.name, sub: a.email, avatarUrl: a.avatarUrl }));
function onSelect(it) {
    name.value = it ? { id: it.id, label: it.label } : null;
    emit('select', it ? { id: it.id, name: it.label } : null);
}
</script>

<template>
    <Combobox
        :id="id"
        v-model="model"
        :size="size"
        :invalid="invalid"
        :clearable="clearable"
        :selected-label="name?.label ?? (model ? 'Loading…' : null)"
        :placeholder="model ? placeholder : (allLabel ?? placeholder)"
        search-placeholder="Search artists"
        empty-text="No artists match"
        avatars
        :search="search"
        @select="onSelect"
    />
</template>
