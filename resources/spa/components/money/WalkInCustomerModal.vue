<script setup>
import { watch } from 'vue';
import { UserPlus } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Modal from '@/components/ui/Modal.vue';

/** Quick-add a walk-in customer from the payment form. `initial` = the search text (null closes). */
const props = defineProps({ initial: { type: String, default: null }, artistId: { type: Number, default: null } });
const emit = defineEmits(['close', 'created']);
const form = useForm({ name: '', email: '', phone: '' });
watch(
    () => props.initial,
    (t) => {
        if (t === null) return;
        form.reset({ name: /@|\d{5}/.test(t) ? '' : t, email: t.includes('@') ? t : '', phone: /^\+?[\d\s()-]{7,}$/.test(t) ? t : '' });
    },
);
const save = form.submit(async (v) => {
    const c = await api.post('/money/payments/walk-in-customers', { ...v, artistId: props.artistId ?? undefined });
    toast.success(c.existing ? `${c.name} already exists — selected.` : `${c.name} added as a walk-in customer.`);
    emit('created', c);
    emit('close');
});
</script>

<template>
    <Modal :open="initial !== null" title="Add walk-in customer" description="They can be invited to set a password later. Add an email to send receipts." @update:open="(v) => !v && emit('close')">
        <form class="space-y-4 pb-2" novalidate @submit.prevent="save">
            <Field v-slot="{ id, invalid }" label="Full name" required :error="form.errors.name"><Input :id="id" v-model="form.values.name" maxlength="100" autocomplete="off" :invalid="invalid" /></Field>
            <Field v-slot="{ id, invalid }" label="Email" :error="form.errors.email"><Input :id="id" v-model="form.values.email" type="email" autocomplete="off" :invalid="invalid" /></Field>
            <Field v-slot="{ id, invalid }" label="Phone" :error="form.errors.phone"><Input :id="id" v-model="form.values.phone" type="tel" autocomplete="off" :invalid="invalid" /></Field>
        </form>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="emit('close')">Cancel</Button>
            <Button :loading="form.busy" loading-text="Adding" @click="save"><UserPlus /> Add customer</Button>
        </template>
    </Modal>
</template>
