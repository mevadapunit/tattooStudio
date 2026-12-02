<script setup>
import { computed, ref, watch } from 'vue';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { isoDay } from '@/lib/format';
import { EXPENSE_METHODS, moneyRole } from '@/lib/money';
import { useForm } from '@/composables/useForm';
import Button from '@/components/ui/Button.vue';
import DatePicker from '@/components/ui/DatePicker.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import Sheet from '@/components/ui/Sheet.vue';
import Textarea from '@/components/ui/Textarea.vue';
import ArtistPicker from './ArtistPicker.vue';

/** Add / edit an expense: exactly one catalog item per entry. `expense` = 'new' | row | null (closed). */
const props = defineProps({ expense: { type: [Object, String], default: null }, items: { type: Array, default: () => [] } });
const emit = defineEmits(['close', 'saved']);
const { multi } = moneyRole();
const isNew = computed(() => props.expense === 'new');
const artist = ref(null);
const form = useForm({ category: '', expenseItemId: '', transactionDate: '', amount: '', paymentMethod: '', note: '' });
watch(
    () => props.expense,
    (e) => {
        if (!e) return;
        if (e === 'new') {
            artist.value = null;
            form.reset({ category: '', expenseItemId: '', transactionDate: isoDay(new Date()), amount: '', paymentMethod: 'Credit Card', note: '' });
        } else {
            artist.value = e.artist;
            form.reset({ category: e.category ?? '', expenseItemId: e.itemId ? String(e.itemId) : '', transactionDate: e.date ?? '', amount: String(e.amount), paymentMethod: e.paymentMethod ?? '', note: e.note ?? '' });
        }
    },
);
const group = computed(() => props.items.find((g) => g.category === form.values.category));
watch(() => form.values.category, () => {
    if (group.value && !group.value.items.some((i) => String(i.id) === form.values.expenseItemId)) form.values.expenseItemId = '';
});
const save = form.submit(async (v) => {
    if (multi && !artist.value) return (form.errors.artistId = 'Please select artist.');
    const body = { artistId: multi ? artist.value?.id : undefined, transactionDate: v.transactionDate, paymentMethod: v.paymentMethod, amount: v.amount, expenseItemId: v.expenseItemId ? Number(v.expenseItemId) : null, note: v.note };
    const r = isNew.value ? await api.post('/money/expenses', body) : await api.put(`/money/expenses/${props.expense.id}`, body);
    toast.success(r.message);
    emit('saved');
    emit('close');
});
</script>

<template>
    <Sheet :open="!!expense" :title="isNew ? 'Add expense' : 'Edit expense'" description="Exactly one expense item per entry." @update:open="(v) => !v && emit('close')">
        <form class="grid gap-4 sm:grid-cols-2" novalidate @submit.prevent="save">
            <Field v-if="multi" v-slot="{ id }" label="Artist" required class="sm:col-span-2" :error="form.errors.artistId">
                <ArtistPicker :id="id" :model-value="artist?.id ?? null" @select="(a) => (artist = a)" />
            </Field>
            <Field v-slot="{ id }" label="Category" required>
                <Select :id="id" v-model="form.values.category" :options="items.map((g) => ({ value: g.category, label: g.label }))" placeholder="Choose category" />
            </Field>
            <Field v-slot="{ id, invalid }" label="Item" required :error="form.errors.expenseItemId">
                <Select :id="id" v-model="form.values.expenseItemId" :options="(group?.items ?? []).map((i) => ({ value: String(i.id), label: i.description }))" :placeholder="group ? 'Choose item' : 'Choose a category first'" :disabled="!group" :invalid="invalid" />
            </Field>
            <Field v-slot="{ id, invalid }" label="Transaction date" required :error="form.errors.transactionDate"><DatePicker :id="id" v-model="form.values.transactionDate" :invalid="invalid" /></Field>
            <Field v-slot="{ id, invalid }" label="Amount" required :error="form.errors.amount"><Input :id="id" v-model="form.values.amount" type="number" step="0.01" min="0" inputmode="decimal" class="tabular" :invalid="invalid"><template #leading>$</template></Input></Field>
            <Field v-slot="{ id, invalid }" label="Payment method" required class="sm:col-span-2" :error="form.errors.paymentMethod">
                <Select :id="id" v-model="form.values.paymentMethod" :options="EXPENSE_METHODS.map((m) => ({ value: m, label: m }))" placeholder="Choose method" :invalid="invalid" />
            </Field>
            <Field v-slot="{ id, invalid }" label="Note" class="sm:col-span-2" :error="form.errors.note"><Textarea :id="id" v-model="form.values.note" :maxlength="2000" class="min-h-20" placeholder="Optional" :invalid="invalid" /></Field>
        </form>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="emit('close')">Cancel</Button>
            <Button :loading="form.busy" loading-text="Saving" @click="save">{{ isNew ? 'Add expense' : 'Save changes' }}</Button>
        </template>
    </Sheet>
</template>
