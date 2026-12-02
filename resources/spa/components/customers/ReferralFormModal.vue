<script setup>
import { watch } from 'vue';
import { Send } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { formatPhone } from '@/lib/customer/constants';
import { useForm } from '@/composables/useForm';
import PhoneInput from '@/components/auth/PhoneInput.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Modal from '@/components/ui/Modal.vue';

/** Refer an artist / edit a referral (tattoome-next ReferralFormModal, referralSchema). */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ referral: { type: Object, default: null } });
const emit = defineEmits(['saved']);

const blank = { firstName: '', lastName: '', phone: '', email: '', instagram: '' };
const form = useForm(blank);

watch(open, (v) => {
    if (!v) return;
    const r = props.referral;
    form.reset(r ? { firstName: r.firstName ?? '', lastName: r.lastName ?? '', phone: r.phone ? formatPhone(r.phone) : '', email: r.email ?? '', instagram: r.instagram ?? '' } : blank);
});

const save = form.submit(async (v) => {
    const res = props.referral ? await api.put(`/referrals/${props.referral.id}`, v) : await api.post('/referrals', v);
    toast.success(res.message);
    open.value = false;
    emit('saved');
});
</script>

<template>
    <Modal v-model:open="open" :title="referral ? 'Edit referral' : 'Refer an artist'" :description="referral ? null : 'We\'ll email them an invitation with your details. They have 5 days to accept.'">
        <form id="referral-form" method="post" class="space-y-4" novalidate @submit.prevent="save">
            <div class="grid gap-4 sm:grid-cols-2">
                <Field label="First name" required :error="form.errors.firstName">
                    <template #default="{ id, invalid, describedby }">
                        <Input :id="id" v-model="form.values.firstName" :invalid="invalid" :aria-describedby="describedby" maxlength="50" autocomplete="off" autofocus />
                    </template>
                </Field>
                <Field label="Last name" :error="form.errors.lastName">
                    <template #default="{ id, invalid, describedby }">
                        <Input :id="id" v-model="form.values.lastName" :invalid="invalid" :aria-describedby="describedby" maxlength="50" autocomplete="off" />
                    </template>
                </Field>
            </div>
            <Field label="Email" required :error="form.errors.email">
                <template #default="{ id, invalid, describedby }">
                    <Input :id="id" v-model="form.values.email" :invalid="invalid" :aria-describedby="describedby" type="email" inputmode="email" autocomplete="off" />
                </template>
            </Field>
            <div class="grid gap-4 sm:grid-cols-2">
                <Field label="Phone" :error="form.errors.phone">
                    <template #default="{ id, invalid, describedby }">
                        <PhoneInput :id="id" v-model="form.values.phone" :invalid="invalid" :aria-describedby="describedby" name="phone" />
                    </template>
                </Field>
                <Field label="Instagram" required :error="form.errors.instagram">
                    <template #default="{ id, invalid, describedby }">
                        <Input :id="id" v-model="form.values.instagram" :invalid="invalid" :aria-describedby="describedby" maxlength="500" placeholder="@handle" autocomplete="off" />
                    </template>
                </Field>
            </div>
        </form>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="open = false">Cancel</Button>
            <Button type="submit" form="referral-form" :loading="form.busy" :loading-text="referral ? 'Saving' : 'Sending'">
                <template v-if="referral">Save changes</template>
                <template v-else><Send /> Send invitation</template>
            </Button>
        </template>
    </Modal>
</template>
