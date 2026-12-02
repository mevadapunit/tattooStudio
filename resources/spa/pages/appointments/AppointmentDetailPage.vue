<script setup>
import { ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api } from '@/lib/api';
import { useRequest } from '@/composables/useRequest';
import { changes, panel } from '@/lib/appointments';
import PageHeader from '@/components/data/PageHeader.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import AppointmentFormSheet from '@/components/appointments/AppointmentFormSheet.vue';
import AppointmentPanel from '@/components/appointments/AppointmentPanel.vue';

/** /admin/appointments/:id and /studio/appointments/:id. */
const route = useRoute();
const router = useRouter();
const p = panel();
const r = useRequest(() => api.get(`/appointments/${route.params.id}`), { deps: () => route.params.id });
watch(() => changes.n, () => r.reload());

const form = ref({ open: false, mode: 'copy', sourceId: null });
function onSaved(id) {
    if (form.value.mode === 'copy' && id) router.push(`${p.base}/appointments/${id}`);
}
</script>

<template>
    <div class="mx-auto max-w-3xl">
        <PageHeader
            :back="{ to: `${p.base}/appointments`, label: 'Appointments' }"
            :title="r.data.value?.designName || 'Appointment'"
            :description="r.data.value ? `${r.data.value.customer?.name ?? 'Customer'} · #${r.data.value.identifier}${p.multiArtist && r.data.value.artist ? ` · ${r.data.value.artist.name}` : ''}` : null"
        >
            <template v-if="r.data.value?.status" #meta><StatusBadge :status="r.data.value.status" /></template>
        </PageHeader>
        <Card>
            <CardBody>
                <div v-if="r.loading.value && !r.data.value" class="space-y-5">
                    <Skeleton class="h-28 rounded-xl" />
                    <div class="flex gap-2"><Skeleton class="h-8 w-28" /><Skeleton class="h-8 w-24" /></div>
                    <div class="grid gap-3 sm:grid-cols-2"><Skeleton class="h-28 rounded-xl" /><Skeleton class="h-28 rounded-xl" /></div>
                    <Skeleton class="h-40 rounded-xl" />
                </div>
                <LoadError v-else-if="r.error.value" :error="r.error.value" title="Couldn't load this appointment" @retry="r.reload()" />
                <AppointmentPanel
                    v-else-if="r.data.value"
                    :appt="r.data.value"
                    @copy="(a) => (form = { open: true, mode: 'copy', sourceId: a.id })"
                    @edit="(a) => (form = { open: true, mode: 'edit', sourceId: a.id })"
                    @deleted="router.push(`${p.base}/appointments`)"
                />
            </CardBody>
        </Card>
        <AppointmentFormSheet v-model:open="form.open" :mode="form.mode" :source-id="form.sourceId" @saved="onSaved" />
    </div>
</template>
