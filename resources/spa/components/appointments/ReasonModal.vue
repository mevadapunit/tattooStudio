<script setup>
import { ref, watch } from 'vue';
import { isApiError } from '@/lib/api';
import { toast } from '@/lib/toast';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Modal from '@/components/ui/Modal.vue';
import Textarea from '@/components/ui/Textarea.vue';

/** One-field confirm dialog (cancel reason, deposit rejection, refund transaction id). */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
    label: { type: String, required: true },
    confirm: { type: String, required: true },
    tone: { type: String, default: 'danger' },
    required: Boolean,
    single: Boolean,
    field: { type: String, default: 'reason' },
    onSubmit: { type: Function, required: true },
});

const value = ref('');
const error = ref(null);
const busy = ref(false);
watch(open, (v) => v && ((value.value = ''), (error.value = null)));

async function go() {
    if (props.required && !value.value.trim()) {
        error.value = `Please enter the ${props.label.toLowerCase()}.`;
        return;
    }
    busy.value = true;
    error.value = null;
    try {
        await props.onSubmit(value.value.trim());
        open.value = false;
    } catch (e) {
        if (isApiError(e) && e.fields[props.field]) error.value = e.fields[props.field];
        else toast.error(isApiError(e) ? e.message : 'Something went wrong. Please try again.');
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <Modal v-model:open="open" :title="title" :description="description">
        <Field v-slot="{ id, invalid }" :label="label" :required="required" :error="error">
            <Input v-if="single" :id="id" v-model="value" :invalid="invalid" autofocus @keydown.enter.prevent="go" />
            <Textarea v-else :id="id" v-model="value" :invalid="invalid" :maxlength="1000" rows="3" class="min-h-20" autofocus />
        </Field>
        <template #footer>
            <Button variant="outline" :disabled="busy" @click="open = false">Back</Button>
            <Button :variant="tone === 'danger' ? 'danger' : 'primary'" :loading="busy" loading-text="Saving" @click="go">{{ confirm }}</Button>
        </template>
    </Modal>
</template>
