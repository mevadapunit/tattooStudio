<script setup>
import { FileCheck2, FileText, Send } from 'lucide-vue-next';
import { fmtDateTime } from '@/lib/format';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';

/** Consent status on the payment forms: on file (with the form link), or "Action required" + Send link. */
defineProps({ consent: { type: Object, required: true }, canSend: Boolean, sending: Boolean, canView: { type: Boolean, default: true }, formHref: { type: String, default: null } });
defineEmits(['send']);
</script>

<template>
    <p v-if="consent.submitted" class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[13px] text-success">
        <FileCheck2 class="size-4" /> Signed consent form on file<template v-if="consent.submittedAt"> ({{ fmtDateTime(consent.submittedAt) }})</template>.
        <a v-if="consent.formId && canView && formHref" :href="formHref" target="_blank" class="inline-flex items-center gap-1 font-medium text-primary hover:underline"><FileText class="size-3.5" /> View form</a>
    </p>
    <Alert v-else tone="warning" title="Action required — Tattoo informed consent & medical form">
        <template v-if="consent.used">The last consent form was used for a previous payment, so this tattoo needs a new one. </template>
        <template v-if="canSend">
            {{ consent.sent ? "The form link was emailed but hasn't been submitted yet. The payment can be recorded once the customer submits it." : 'The consent & medical form has not been submitted yet. An email will be sent to the customer to submit the form.' }}
        </template>
        <template v-else>The consent & medical form has not been submitted, and the customer has no email to send it to. Add an email to their profile to send the form.</template>
        <div v-if="canSend" class="mt-2">
            <Button size="sm" variant="outline" :loading="sending" loading-text="Sending…" @click="$emit('send')"><Send /> {{ consent.sent ? 'Resend link' : 'Send consent link' }}</Button>
        </div>
    </Alert>
</template>
