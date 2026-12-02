<script setup>
import { computed, onBeforeUnmount, reactive, watch } from 'vue';
import { CheckCircle2, XCircle } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { formatPhone } from '@/lib/customer/constants';
import { stateCode, US_STATES } from '@/lib/customers';
import { useForm } from '@/composables/useForm';
import PhoneInput from '@/components/auth/PhoneInput.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import Sheet from '@/components/ui/Sheet.vue';
import Spinner from '@/components/ui/Spinner.vue';
import SwitchRow from '@/components/ui/SwitchRow.vue';

/**
 * Add / edit customer slide-over (tattoome-next CustomerSheet). Pass `customer` to edit; omit it to
 * create. New customers get a set-password invite instead of the legacy "password = email".
 */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ customer: { type: Object, default: null } });
const emit = defineEmits(['saved']);

const blank = { name: '', username: '', email: '', phone: '', address: '', city: '', state: '', zipcode: '', sendInvite: true };
const form = useForm(blank);
let initial = '';
const fields = (v) => JSON.stringify([v.name, v.phone, v.address, v.city, v.state, v.zipcode]);
const dirty = computed(() => fields(form.values) !== initial);

watch(open, (v) => {
    if (!v) return;
    const c = props.customer;
    form.reset(
        c
            ? { ...blank, name: c.name ?? '', phone: c.phone ? formatPhone(c.phone) : '', address: c.address ?? '', city: c.city ?? '', state: stateCode(c.state), zipcode: c.zipcode ?? '' }
            : blank,
    );
    initial = fields(form.values);
    Object.assign(check.email, { pending: false, result: null });
    Object.assign(check.username, { pending: false, result: null });
});

const stateOptions = [{ value: '', label: '—' }, ...US_STATES.map(([code, name]) => ({ value: code, label: `${code} · ${name}` }))];

// Live availability (debounced) for email and username on create.
const check = reactive({ email: { pending: false, result: null }, username: { pending: false, result: null } });
const timers = {};
function watchAvailability(field, minLen) {
    watch(
        () => form.values[field],
        (raw) => {
            clearTimeout(timers[field]);
            const v = String(raw ?? '').trim();
            const enabled = open.value && !props.customer && v.length >= minLen && (field !== 'email' || v.includes('@'));
            check[field].result = null;
            check[field].pending = enabled;
            if (!enabled) return;
            timers[field] = setTimeout(async () => {
                try {
                    const r = await api.get('/admin/customers/availability', { [field]: v });
                    if (String(form.values[field] ?? '').trim() === v) check[field].result = r[field] ?? null;
                } catch {
                    check[field].result = null;
                } finally {
                    if (String(form.values[field] ?? '').trim() === v) check[field].pending = false;
                }
            }, 400);
        },
    );
}
watchAvailability('email', 5);
watchAvailability('username', 3);
onBeforeUnmount(() => Object.values(timers).forEach(clearTimeout));
const taken = (f) => (check[f].result && !check[f].result.available ? (check[f].result.message ?? 'Not available') : null);
const blocked = computed(() => Boolean(taken('email') || taken('username')));

const save = form.submit(async (v) => {
    const body = { name: v.name, phone: v.phone, address: v.address, city: v.city, state: v.state, zipcode: v.zipcode };
    const r = props.customer
        ? await api.put(`/admin/customers/${props.customer.id}`, body)
        : await api.post('/admin/customers', { ...body, username: v.username, email: v.email, sendInvite: v.sendInvite });
    toast.success(r.message);
    open.value = false;
    emit('saved', r.id ?? props.customer?.id);
});
</script>

<template>
    <Sheet v-model:open="open" :title="customer ? 'Edit customer' : 'Add customer'" :description="customer ? customer.email : 'They\'ll get an email with a link to set their password.'">
        <form id="customer-form" method="post" class="space-y-4" novalidate @submit.prevent="save">
            <div v-if="customer" class="grid gap-4 sm:grid-cols-2">
                <Field label="Username" hint="Can't be changed">
                    <template #default="{ id }"><Input :id="id" :model-value="customer.username" readonly disabled /></template>
                </Field>
                <Field label="Email" hint="Can't be changed">
                    <template #default="{ id }"><Input :id="id" :model-value="customer.email" readonly disabled /></template>
                </Field>
            </div>

            <Field label="Full name" required :error="form.errors.name">
                <template #default="{ id, invalid, describedby }">
                    <Input :id="id" v-model="form.values.name" :invalid="invalid" :aria-describedby="describedby" maxlength="80" autocomplete="off" placeholder="Jordan Rivera" />
                </template>
            </Field>
            <Field label="Mobile phone" required :error="form.errors.phone">
                <template #default="{ id, invalid, describedby }">
                    <PhoneInput :id="id" v-model="form.values.phone" :invalid="invalid" :aria-describedby="describedby" name="phone" />
                </template>
            </Field>
            <Field label="Street address" :error="form.errors.address">
                <template #default="{ id, invalid, describedby }">
                    <Input :id="id" v-model="form.values.address" :invalid="invalid" :aria-describedby="describedby" maxlength="160" autocomplete="street-address" placeholder="Start typing an address" />
                </template>
            </Field>
            <div class="grid gap-4 sm:grid-cols-[1fr_8rem_7rem]">
                <Field label="City" :error="form.errors.city">
                    <template #default="{ id, invalid, describedby }">
                        <Input :id="id" v-model="form.values.city" :invalid="invalid" :aria-describedby="describedby" maxlength="80" />
                    </template>
                </Field>
                <Field label="State" :error="form.errors.state">
                    <template #default="{ id, invalid }">
                        <Select :id="id" v-model="form.values.state" :invalid="invalid" placeholder="—" :options="stateOptions" />
                    </template>
                </Field>
                <Field label="ZIP" :error="form.errors.zipcode">
                    <template #default="{ id, invalid, describedby }">
                        <Input :id="id" v-model="form.values.zipcode" :invalid="invalid" :aria-describedby="describedby" inputmode="numeric" maxlength="10" autocomplete="postal-code" class="tabular" />
                    </template>
                </Field>
            </div>

            <template v-if="!customer">
                <div class="grid gap-4 sm:grid-cols-2">
                    <Field label="Username" required :error="form.errors.username || taken('username')">
                        <template #default="{ id, invalid, describedby }">
                            <Input :id="id" v-model="form.values.username" :invalid="invalid" :aria-describedby="describedby" maxlength="30" autocomplete="off" autocapitalize="none">
                                <template v-if="check.username.pending || check.username.result" #trailing>
                                    <Spinner v-if="check.username.pending" class="mr-1.5 size-4 text-muted-foreground" />
                                    <CheckCircle2 v-else-if="check.username.result.available" class="mr-1.5 size-4 text-success" aria-label="Available" />
                                    <XCircle v-else class="mr-1.5 size-4 text-danger" aria-label="Not available" />
                                </template>
                            </Input>
                        </template>
                    </Field>
                    <Field label="Email" required :error="form.errors.email || taken('email')">
                        <template #default="{ id, invalid, describedby }">
                            <Input :id="id" v-model="form.values.email" :invalid="invalid" :aria-describedby="describedby" type="email" autocomplete="off">
                                <template v-if="check.email.pending || check.email.result" #trailing>
                                    <Spinner v-if="check.email.pending" class="mr-1.5 size-4 text-muted-foreground" />
                                    <CheckCircle2 v-else-if="check.email.result.available" class="mr-1.5 size-4 text-success" aria-label="Available" />
                                    <XCircle v-else class="mr-1.5 size-4 text-danger" aria-label="Not available" />
                                </template>
                            </Input>
                        </template>
                    </Field>
                </div>
                <div class="rounded-xl border px-4">
                    <SwitchRow
                        v-model="form.values.sendInvite"
                        title="Email a set-password link"
                        description="Lets them sign in to see appointments, forms and invoices. You can resend it later."
                    />
                </div>
            </template>
        </form>

        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="open = false">Cancel</Button>
            <Button v-if="customer" type="submit" form="customer-form" :loading="form.busy" loading-text="Saving" :disabled="!dirty">Save changes</Button>
            <Button v-else type="submit" form="customer-form" :loading="form.busy" loading-text="Adding" :disabled="blocked">Add customer</Button>
        </template>
    </Sheet>
</template>
