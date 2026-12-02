<script setup>
import { computed, ref, watch } from 'vue';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { ccFee, consentBlocks, hasEmail, isCard, methodOptions, n, round2 } from '@/lib/money';
import { useForm } from '@/composables/useForm';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Modal from '@/components/ui/Modal.vue';
import Select from '@/components/ui/Select.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import SwitchRow from '@/components/ui/SwitchRow.vue';
import ConsentNotice from './ConsentNotice.vue';
import SumRow from './SumRow.vue';

/**
 * Add an installment (amount ≤ balance due, server-checked) and email the updated receipt.
 * `paymentId` (null = closed), or the older `v-model:open` + `payment` object form.
 */
const props = defineProps({ paymentId: { type: Number, default: null }, payment: { type: Object, default: null } });
const openModel = defineModel('open', { type: Boolean, default: false });
const emit = defineEmits(['close', 'saved']);
const id = computed(() => props.paymentId ?? (openModel.value ? (props.payment?.id ?? null) : null));
const close = () => {
    openModel.value = false;
    emit('close');
};
const p = ref(null);
const sending = ref(false);
const form = useForm({ amount: '', method: '', tips: '', tipMethod: '', sendReceipt: true });

async function load() {
    p.value = null;
    if (!id.value) return;
    p.value = await api.get(`/money/payments/${id.value}`);
    form.reset({ amount: String(p.value.totals.due), method: p.value.artist?.paymentMethods?.[0] ?? 'cash', tips: '', tipMethod: '', sendReceipt: hasEmail(p.value.customer.email) });
}
watch(id, load, { immediate: true });

const s = computed(() => p.value?.artist);
const fee = computed(() => (s.value && isCard(form.values.method) ? ccFee(n(form.values.amount), s.value) : 0));
const tipFee = computed(() => (s.value && n(form.values.tips) > 0 && isCard(form.values.tipMethod) ? ccFee(n(form.values.tips), s.value) : 0));
const after = computed(() => (p.value ? round2(Math.max(p.value.totals.due - n(form.values.amount), 0)) : 0));
const over = computed(() => !!p.value && n(form.values.amount) > p.value.totals.due);
const canSend = computed(() => hasEmail(p.value?.customer.email));
const blocked = computed(() => !!p.value && consentBlocks(p.value.consent, canSend.value, p.value.consent.required));

async function sendConsent() {
    if (!(await confirmAction({ title: `${p.value.consent.sent ? 'Resend' : 'Send'} the consent form to ${p.value.customer.name}?`, description: 'They get an email with a link to the informed consent & medical form.', confirmLabel: p.value.consent.sent ? 'Resend link' : 'Send link', tone: 'primary' }))) return;
    sending.value = true;
    try {
        const c = p.value.consent;
        const r = c.appointmentId ? await api.post(`/appointments/${c.appointmentId}/consent`) : await api.post('/consent/send', { quoteId: c.quoteId });
        toast.success(r.message || 'Consent email sent.');
        await load();
    } catch (e) {
        toast.error(e.message || 'Could not send the consent email.');
    } finally {
        sending.value = false;
    }
}

const save = form.submit(async (v) => {
    if (blocked.value) return;
    const r = await api.post(`/money/payments/${id.value}/installments`, { ...v, tipMethod: n(v.tips) > 0 ? v.tipMethod : null });
    toast.success(r.message, { description: r.receipt === 'queued' ? 'Updated receipt emailed to the customer.' : undefined });
    emit('saved');
    close();
});
</script>

<template>
    <Modal :open="!!id" title="Add installment" :description="p ? `${p.customer.name} · ${p.design ?? 'Payment'} · ${money(p.totals.due)} due` : null" @update:open="(v) => !v && close()">
        <div v-if="!p" class="space-y-3 pb-2"><Skeleton class="h-9" /><Skeleton class="h-9" /><Skeleton class="h-20" /></div>
        <form v-else class="space-y-4 pb-2" novalidate @submit.prevent="save">
            <ConsentNotice v-if="p.consent.required && !p.consent.submitted" :consent="p.consent" :can-send="canSend" :sending="sending" @send="sendConsent" />
            <div class="grid gap-4 sm:grid-cols-2">
                <Field v-slot="{ id, invalid }" label="Amount" required :error="form.errors.amount || (over ? `At most ${money(p.totals.due)}` : null)">
                    <Input :id="id" v-model="form.values.amount" type="number" step="0.01" min="0" inputmode="decimal" class="tabular" :invalid="invalid || over"><template #leading>$</template></Input>
                </Field>
                <Field v-slot="{ id, invalid }" label="Pay type" required :error="form.errors.method">
                    <Select :id="id" v-model="form.values.method" :options="methodOptions(p.artist?.paymentMethods)" placeholder="Choose method" :invalid="invalid" />
                </Field>
                <Field v-slot="{ id, invalid }" label="Tips" :error="form.errors.tips">
                    <Input :id="id" v-model="form.values.tips" type="number" step="0.01" min="0" inputmode="decimal" class="tabular" :invalid="invalid"><template #leading>$</template></Input>
                </Field>
                <Field v-slot="{ id, invalid }" label="Tip pay type" :error="form.errors.tipMethod">
                    <Select :id="id" v-model="form.values.tipMethod" :options="methodOptions(p.artist?.paymentMethods)" :placeholder="n(form.values.tips) > 0 ? 'Choose method' : 'No tip'" :invalid="invalid" />
                </Field>
            </div>
            <div class="rounded-xl border bg-muted/30 px-4 py-2">
                <SumRow label="Balance now" :value="money(p.totals.due)" />
                <SumRow label="This installment" :value="money(n(form.values.amount))" />
                <SumRow v-if="fee > 0" label="Card fee" :value="money(fee)" />
                <SumRow v-if="tipFee > 0" label="Tip card fee" :value="money(tipFee)" />
                <SumRow label="Remaining after" :value="money(after)" strong :tone="after > 0 ? 'danger' : 'success'" />
            </div>
            <SwitchRow v-model="form.values.sendReceipt" title="Email updated receipt" :description="canSend ? `To ${p.customer.email}` : 'Customer has no email on file'" :disabled="!canSend" />
        </form>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="close">Cancel</Button>
            <Button :loading="form.busy" loading-text="Saving" :disabled="!p || over || p.totals.due <= 0 || blocked" @click="save">Add {{ n(form.values.amount) > 0 ? money(n(form.values.amount)) : 'installment' }}</Button>
        </template>
    </Modal>
</template>
