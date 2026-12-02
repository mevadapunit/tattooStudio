<script setup>
import { watch } from 'vue';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Modal from '@/components/ui/Modal.vue';
import Textarea from '@/components/ui/Textarea.vue';

/** Reject an artist request with an optional note (tattoome-next RejectModal). v-model:request = row or null. */
const request = defineModel('request', { type: Object, default: null });
const emit = defineEmits(['done']);
const form = useForm({ reason: '' });
watch(request, () => form.reset());
const save = form.submit(async (v) => {
    if (v.reason.length > 1000) return (form.errors.reason = 'At most 1000 characters');
    const res = await api.post(`/artist-requests/${request.value.id}/reject`, v);
    toast.success(res.message);
    request.value = null;
    emit('done');
});
</script>

<template>
    <Modal :open="Boolean(request)" title="Reject request" :description="request ? `${request.firstName} will get an email saying their request wasn't approved.` : null" @update:open="(v) => !v && !form.busy && (request = null)">
        <form method="post" novalidate @submit.prevent="save">
            <Field v-slot="{ id, invalid }" label="Note to the requester" hint="Optional. Included in the email." :error="form.errors.reason">
                <Textarea :id="id" v-model="form.values.reason" :invalid="invalid" maxlength="1000" rows="4" placeholder="e.g. We need a portfolio link before we can approve your account." />
            </Field>
        </form>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="request = null">Cancel</Button>
            <Button variant="danger" :loading="form.busy" loading-text="Rejecting" @click="save">Reject and notify</Button>
        </template>
    </Modal>
</template>
