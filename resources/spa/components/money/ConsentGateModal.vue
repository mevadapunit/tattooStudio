<script setup>
import { Send, Stethoscope } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';

/** Shown when saving while the consent form is pending (Laravel "Action Required" modal). */
const open = defineModel('open', { type: Boolean, default: false });
defineProps({ sending: Boolean });
defineEmits(['send']);
</script>

<template>
    <Modal v-model:open="open" title="Action required" description="Tattoo informed consent & medical form">
        <div class="flex items-start gap-3 pb-2">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-warning-soft text-warning"><Stethoscope class="size-5" /></span>
            <p class="text-sm text-foreground/80">The TATTOO INFORMED CONSENT &amp; MEDICAL form has not been submitted yet. An email will be sent to the customer to submit the form. Record the payment once it's in.</p>
        </div>
        <template #footer>
            <Button variant="outline" :disabled="sending" @click="open = false">Close</Button>
            <Button :loading="sending" loading-text="Sending…" @click="$emit('send')"><Send /> Send consent link</Button>
        </template>
    </Modal>
</template>
