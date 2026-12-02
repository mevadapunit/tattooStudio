<script setup>
import { computed, ref } from 'vue';
import { CheckCircle2, FileText, Hourglass, Info, Send, Stethoscope } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { changed } from '@/lib/appointments';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';

/**
 * "Medical" column: icon + Submitted/Pending, opening the Medical History / Consent Form dialog —
 * view the submitted form, or email the customer the form link. `target` = { appointmentId } or { quoteId }.
 */
const props = defineProps({
    submitted: Boolean,
    formId: { type: Number, default: null },
    target: { type: Object, default: null },
    /** Studio Admin can send the form but not read medical answers. */
    canView: Boolean,
    canSend: { type: Boolean, default: true },
    context: { type: String, default: 'appointment' },
});
const emit = defineEmits(['sent']);
const open = ref(false);
const busy = ref(false);
const base = computed(() => (auth.user?.role === 'ADMIN' ? '/admin' : '/studio'));

async function send() {
    if (!(await confirmAction({ title: 'Send the consent form?', description: 'The customer gets the medical history / consent form link by email.', confirmLabel: 'Send', tone: 'primary' }))) return;
    busy.value = true;
    try {
        const res = props.target?.appointmentId ? await api.post(`/appointments/${props.target.appointmentId}/consent`) : await api.post('/consent/send', props.target);
        toast.success(res.message || 'Consent email sent.');
        open.value = false;
        changed();
        emit('sent');
    } catch (e) {
        toast.error(e.message);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <button
        type="button"
        class="group/med inline-flex items-center gap-2 rounded-lg py-1 pl-1 pr-2 text-left transition-colors hover:bg-foreground/[0.05]"
        :aria-label="`Medical history: ${submitted ? 'submitted' : 'pending'}`"
        @click.stop="open = true"
    >
        <span :class="['grid size-7 place-items-center rounded-md', submitted ? 'bg-success-soft text-success' : 'bg-warning-soft text-warning']"><Stethoscope class="size-4" /></span>
        <Badge :tone="submitted ? 'success' : 'warning'">{{ submitted ? 'Submitted' : 'Pending' }}</Badge>
    </button>

    <Modal v-model:open="open" title="Medical History / Consent Form" :description="context === 'appointment' ? 'For this appointment.' : 'For this payment\'s booking.'">
        <div class="flex flex-col items-center py-2 text-center">
            <span :class="['grid size-16 place-items-center rounded-full', submitted ? 'bg-success-soft text-success' : 'bg-warning-soft text-warning']">
                <CheckCircle2 v-if="submitted" class="size-8" />
                <Hourglass v-else class="size-8" />
            </span>
            <p :class="['mt-4 text-[15px] font-medium', submitted ? 'text-success' : 'text-foreground']">
                {{ submitted ? 'Medical consent form has been submitted.' : 'Medical consent form not submitted yet.' }}
            </p>
            <div class="mt-6 flex flex-wrap justify-center gap-2">
                <Button v-if="submitted && formId && canView" :to="`${base}/medical-forms/${formId}`"><FileText /> View consent form</Button>
                <p v-if="submitted && !canView" class="text-[13px] text-muted-foreground">Sign in with the artist account to read the form.</p>
                <template v-if="!submitted">
                    <Button v-if="canSend && target" :loading="busy" loading-text="Sending consent email…" @click="send"><Send /> Send consent email</Button>
                    <p v-else class="text-[13px] text-muted-foreground">There's no booking to attach a consent form to.</p>
                </template>
            </div>
            <p v-if="!submitted && canSend && target" class="mt-4 flex items-center gap-1.5 text-xs text-muted-foreground">
                <Info class="size-3.5" /> One form per appointment. Sending again sends the same form; it stays open until the customer submits it.
            </p>
        </div>
    </Modal>
</template>
