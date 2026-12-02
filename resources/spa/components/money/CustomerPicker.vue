<script setup>
import { UserPlus } from 'lucide-vue-next';
import { api } from '@/lib/api';
import Combobox from './Combobox.vue';

/** Customer search for one artist with an "Add walk-in customer" shortcut. */
const model = defineModel({ type: Number, default: null });
const props = defineProps({ artistId: { type: Number, default: null }, label: { type: String, default: null }, invalid: Boolean, disabled: Boolean, id: { type: String, default: null } });
const emit = defineEmits(['select', 'create']);
const cache = new Map();
async function search(q) {
    const rows = await api.get('/money/payments/artist-customers', { artistId: props.artistId ?? undefined, q: q || undefined });
    rows.forEach((r) => cache.set(r.id, r));
    return rows.map((r) => ({ id: r.id, label: r.name, sub: [r.email, r.phone].filter(Boolean).join(' · ') || null, badge: r.walkIn ? 'Walk-in' : null }));
}
const onSelect = (it) => emit('select', it ? (cache.get(it.id) ?? { id: it.id, name: it.label, email: null, phone: null, walkIn: false }) : null);
</script>

<template>
    <Combobox
        :id="id"
        v-model="model"
        :invalid="invalid"
        :disabled="disabled"
        :selected-label="label"
        :placeholder="artistId || !disabled ? 'Search customers' : 'Choose an artist first'"
        search-placeholder="Name, email or phone"
        empty-text="No customers found"
        avatars
        :search="search"
        @select="onSelect"
    >
        <template #footer="{ q, close }">
            <button type="button" class="flex w-full items-center gap-2 rounded-md px-2 py-2 text-left text-[13px] font-medium text-primary hover:bg-primary-soft" @click="(close(), emit('create', q))">
                <UserPlus class="size-4" /> Add walk-in customer<template v-if="q"> “{{ q }}”</template>
            </button>
        </template>
    </Combobox>
</template>
