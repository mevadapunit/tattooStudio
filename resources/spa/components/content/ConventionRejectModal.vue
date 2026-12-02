<script setup>
import { ref, watch } from 'vue';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Modal from '@/components/ui/Modal.vue';
import Textarea from '@/components/ui/Textarea.vue';

/** Reject with a reason (required, max 500); the submitter gets the rejection email. */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ convention: { type: Object, default: null } });
const emit = defineEmits(['done']);
const reason = ref('');
const error = ref(null);
const busy = ref(false);
watch(open, (v) => v && ((reason.value = ''), (error.value = null)));

async function submit() {
    error.value = null;
    if (!reason.value.trim()) {
        error.value = 'Please provide a reason for rejection.';
        return;
    }
    busy.value = true;
    try {
        const res = await api.post(`/content/conventions/${props.convention.id}/reject`, { reject_reason: reason.value.trim() });
        toast.success(res.message);
        open.value = false;
        emit('done', res.convention);
    } catch (e) {
        error.value = e.fields?.reject_reason ?? null;
        if (!error.value) toast.error(e.message);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <Modal v-model:open="open" :title="`Reject ${convention?.eventName ?? 'convention'}?`" description="The submitter gets an email with your reason.">
        <Field v-slot="p" label="Reason for rejection" required :error="error">
            <Textarea :id="p.id" v-model="reason" :invalid="p.invalid" :maxlength="500" rows="4" placeholder="Enter rejection reason…" />
        </Field>
        <template #footer>
            <Button variant="outline" :disabled="busy" @click="open = false">Cancel</Button>
            <Button variant="danger" :loading="busy" loading-text="Rejecting" @click="submit">Reject and email</Button>
        </template>
    </Modal>
</template>
