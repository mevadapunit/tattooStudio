<script setup>
import { ref, watch } from 'vue';
import { CalendarDays } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { methodOptions, n } from '@/lib/money';
import { useForm } from '@/composables/useForm';
import Button from '@/components/ui/Button.vue';
import DatePicker from '@/components/ui/DatePicker.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import Sheet from '@/components/ui/Sheet.vue';
import SwitchRow from '@/components/ui/SwitchRow.vue';
import Textarea from '@/components/ui/Textarea.vue';

/** Edit a payment's job details, price and tip (paid amounts change through installments). */
const props = defineProps({ payment: { type: Object, default: null } });
const emit = defineEmits(['close', 'saved']);
const placements = ref([]);
const form = useForm({ design: '', placementId: '', price: '', tips: '', tipMethod: '', tipReimbursed: false, date: '', notes: '' });
watch(
    () => props.payment,
    async (p) => {
        if (!p) return;
        form.reset({ design: p.design ?? '', placementId: p.placementId ? String(p.placementId) : '', price: String(p.totals.price), tips: p.totals.tips ? String(p.totals.tips) : '', tipMethod: p.tipMethod ?? '', tipReimbursed: p.tipReimbursed, date: p.date, notes: p.notes ?? '' });
        if (!placements.value.length) placements.value = (await api.get('/money/payments/options', { artistId: p.artist?.id }).catch(() => ({ placements: [] }))).placements;
    },
);
const save = form.submit(async (v) => {
    const r = await api.put(`/money/payments/${props.payment.id}`, { ...v, placementId: v.placementId ? Number(v.placementId) : null, tips: v.tips || 0, tipMethod: n(v.tips) > 0 ? v.tipMethod : null });
    toast.success(r.message);
    emit('saved');
    emit('close');
});
</script>

<template>
    <Sheet :open="!!payment" title="Edit payment" description="Amounts paid are changed through installments, not here." @update:open="(v) => !v && emit('close')">
        <form v-if="payment" class="grid gap-4 sm:grid-cols-2" novalidate @submit.prevent="save">
            <Field v-slot="{ id, invalid }" label="Design" required class="sm:col-span-2" :error="form.errors.design"><Input :id="id" v-model="form.values.design" maxlength="150" :invalid="invalid" /></Field>
            <Field v-slot="{ id }" label="Placement"><Select :id="id" v-model="form.values.placementId" :options="placements.map((p) => ({ value: String(p.value), label: p.label }))" placeholder="Choose placement" /></Field>
            <Field v-slot="{ id, invalid }" label="Job date" required :error="form.errors.date"><DatePicker :id="id" v-model="form.values.date" :invalid="invalid" /></Field>
            <Field v-slot="{ id, invalid }" label="Price" required :error="form.errors.price" :hint="`At least ${money(payment.totals.paid)} (already paid)`">
                <Input :id="id" v-model="form.values.price" type="number" step="0.01" min="0" class="tabular" :invalid="invalid"><template #leading>$</template></Input>
            </Field>
            <Field v-slot="{ id, invalid }" label="Tips" :error="form.errors.tips"><Input :id="id" v-model="form.values.tips" type="number" step="0.01" min="0" class="tabular" :invalid="invalid"><template #leading>$</template></Input></Field>
            <Field v-slot="{ id, invalid }" label="Tip pay type" :error="form.errors.tipMethod"><Select :id="id" v-model="form.values.tipMethod" :options="methodOptions(payment.artist?.paymentMethods)" placeholder="No tip" :invalid="invalid" /></Field>
            <div class="sm:col-span-2"><SwitchRow v-model="form.values.tipReimbursed" title="Card tip fee reimbursed" description="Only matters when the tip was paid by card." /></div>
            <Field v-slot="{ id, invalid }" label="Notes" class="sm:col-span-2" :error="form.errors.notes"><Textarea :id="id" v-model="form.values.notes" :maxlength="2000" :invalid="invalid" /></Field>
            <p class="flex items-center gap-1.5 text-xs text-muted-foreground sm:col-span-2"><CalendarDays class="size-3.5" /> Installment dates are kept as recorded.</p>
        </form>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="emit('close')">Cancel</Button>
            <Button :loading="form.busy" loading-text="Saving" @click="save">Save changes</Button>
        </template>
    </Sheet>
</template>
