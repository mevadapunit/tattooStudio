<script setup>
import { computed, ref, watch } from 'vue';
import { api } from '@/lib/api';
import { changes } from '@/lib/appointments';
import LoadError from '@/components/ui/LoadError.vue';
import Sheet from '@/components/ui/Sheet.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import AppointmentPanel from './AppointmentPanel.vue';

/** Quick-view slide-over (list rows, calendar events). v-model:id = open appointment id or null. */
const id = defineModel('id', { type: Number, default: null });
const emit = defineEmits(['copy', 'edit']);

const data = ref(null);
const error = ref(null);
const loading = ref(false);
let seq = 0;

async function load(soft = false) {
    if (!id.value) return;
    const mine = ++seq;
    if (!soft) {
        loading.value = true;
        data.value = null;
    }
    error.value = null;
    try {
        const res = await api.get(`/appointments/${id.value}`);
        if (mine === seq) data.value = res;
    } catch (e) {
        if (mine === seq) error.value = e;
    } finally {
        if (mine === seq) loading.value = false;
    }
}
watch(id, () => load(), { immediate: true });
watch(() => changes.n, () => id.value && load(true));

const open = computed({ get: () => Boolean(id.value), set: (v) => !v && (id.value = null) });
</script>

<template>
    <Sheet v-model:open="open" :title="data?.customer?.name ?? 'Appointment'" :description="data ? `#${data.identifier}` : null">
        <div v-if="loading" class="space-y-5">
            <Skeleton class="h-28 rounded-xl" />
            <div class="flex gap-2"><Skeleton class="h-8 w-28" /><Skeleton class="h-8 w-24" /></div>
            <div class="grid gap-3 sm:grid-cols-2"><Skeleton class="h-28 rounded-xl" /><Skeleton class="h-28 rounded-xl" /></div>
            <Skeleton class="h-40 rounded-xl" />
        </div>
        <LoadError v-else-if="error" :error="error" title="Couldn't load this appointment" @retry="load()" />
        <AppointmentPanel v-else-if="data" :appt="data" compact @copy="(a) => emit('copy', a)" @edit="(a) => emit('edit', a)" @deleted="id = null" />
    </Sheet>
</template>
