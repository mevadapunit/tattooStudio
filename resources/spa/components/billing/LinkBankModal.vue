<script setup>
import { computed, ref, watch } from 'vue';
import { BadgeCheck, Landmark, Link2, ShieldCheck } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { linkBankWithStripe } from '@/lib/billing/stripe';
import { useForm } from '@/composables/useForm';
import Segmented from '@/components/data/Segmented.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Modal from '@/components/ui/Modal.vue';

/**
 * Bank account form (Stripe Financial Connections, verified instantly).
 *   mode "link"   : first bank         → POST /billing/bank
 *   mode "relink" : replace `bank`     → PUT  /billing/bank/{id} with fcAccountId (live plans move to it, no charge)
 *   mode "edit"   : holder details     → PUT  /billing/bank/{id}; "Use a different bank" emits relink
 */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({
    mode: { type: String, default: 'link' },
    bank: { type: Object, default: null },
    defaultName: { type: String, default: '' },
    stripeReady: { type: Boolean, default: true },
});
const emit = defineEmits(['saved', 'relink']);

const STAGE = { starting: 'Starting secure session', linking: 'Waiting for your bank', confirming: 'Verifying account', saving: 'Saving' };
const form = useForm({ accountHolderName: '', accountHolderType: 'PERSONAL', referenceInfo: 'TattooMe Subscription' });
const stage = ref(null);
const linked = ref(null);
const error = ref(null);
const busy = computed(() => stage.value !== null || form.busy);

watch(open, (v) => {
    if (!v) return;
    form.reset({
        accountHolderName: props.bank?.holderName ?? props.defaultName ?? '',
        accountHolderType: props.bank?.holderType ?? 'PERSONAL',
        referenceInfo: props.bank?.referenceInfo ?? 'TattooMe Subscription',
    });
    linked.value = null;
    error.value = null;
    stage.value = null;
});

const title = computed(() => ({ link: 'Link your bank account', relink: 'Link a new bank', edit: 'Edit bank details' })[props.mode]);
const description = computed(
    () =>
        ({
            link: 'Log in to your bank through Stripe — your account is verified instantly.',
            relink: 'Your plan switches to the new bank from the next payment. Nothing is charged now.',
            edit: props.bank ? `${props.bank.bankName} ${props.bank.last4 ?? ''}` : null,
        })[props.mode],
);

const save = form.submit(async (v) => {
    error.value = null;
    const body = { ...v, referenceInfo: v.referenceInfo || null };
    if (props.mode === 'edit') {
        const r = await api.put(`/billing/bank/${props.bank.id}`, body);
        toast.success(r.message);
        emit('saved');
        open.value = false;
        return;
    }
    try {
        const account = linked.value ?? (await linkBankWithStripe((s) => (stage.value = s)));
        if (!account) return; // closed Stripe's window without linking
        if (!account.usable) throw new Error("This account can't be used for ACH payments. Please link a checking account.");
        linked.value = account;
        stage.value = 'saving';
        const r = props.mode === 'relink' ? await api.put(`/billing/bank/${props.bank.id}`, { ...body, fcAccountId: account.id }) : await api.post('/billing/bank', { ...body, fcAccountId: account.id });
        toast.success(r.message);
        emit('saved');
        open.value = false;
    } catch (e) {
        if (e?.fields && Object.keys(e.fields).length) throw e; // 422 → fields
        error.value = e?.message ?? 'Bank linking failed. Please try again.';
    } finally {
        stage.value = null;
    }
});
const HOLDER = [
    { value: 'PERSONAL', label: 'Personal' },
    { value: 'BUSINESS', label: 'Business' },
];
</script>

<template>
    <Modal :open="open" :title="title" :description="description" @update:open="(v) => !busy && (open = v)">
        <form class="space-y-4" novalidate @submit.prevent="save">
            <Alert v-if="mode !== 'edit' && !stripeReady" tone="warning" title="Bank linking is unavailable">Stripe isn't configured on this server yet. Please contact support.</Alert>
            <Alert v-if="error" tone="danger">{{ error }}</Alert>
            <div v-if="linked" class="flex animate-rise items-center gap-3 rounded-xl border border-success/30 bg-success-soft p-3 text-sm">
                <BadgeCheck class="size-5 text-success" />
                <span>Bank linked &amp; verified: <strong>{{ linked.bankName }}</strong> <span class="tabular">{{ linked.last4 ? `••••${linked.last4}` : '' }}</span></span>
            </div>
            <Field v-slot="f" label="Account holder name" :error="form.errors.accountHolderName" required>
                <Input :id="f.id" v-model="form.values.accountHolderName" :invalid="f.invalid" maxlength="64" autocomplete="name" :disabled="busy" />
            </Field>
            <Field label="Account holder type">
                <Segmented v-model="form.values.accountHolderType" label="Account holder type" :options="HOLDER" />
            </Field>
            <Field v-if="mode !== 'edit'" v-slot="f" label="Reference" hint="Shown on your bank statement description.">
                <Input :id="f.id" v-model="form.values.referenceInfo" readonly class="bg-muted/40" />
            </Field>
            <div v-if="mode !== 'edit'" class="flex gap-3 rounded-xl bg-muted/50 p-3 text-[13px] text-muted-foreground">
                <ShieldCheck class="mt-0.5 size-4 shrink-0 text-success" />
                <p>Stripe connects to your bank securely. TattooMe never sees your login, and only the last 4 digits of your account are stored. US checking accounts only.</p>
            </div>
            <button
                v-else
                type="button"
                class="flex w-full items-center gap-3 rounded-xl border border-dashed p-3 text-left text-sm transition-colors hover:bg-muted/50"
                @click="(open = false), emit('relink')"
            >
                <Landmark class="size-5 text-primary" />
                <span class="flex-1">
                    <span class="block font-medium">Use a different bank</span>
                    <span class="text-[13px] text-muted-foreground">Link a new account. Your plan moves to it from the next payment.</span>
                </span>
            </button>
        </form>
        <template #footer>
            <Button variant="outline" :disabled="busy" @click="open = false">Cancel</Button>
            <Button v-if="mode === 'edit'" :loading="form.busy" loading-text="Saving" @click="save">Save changes</Button>
            <Button v-else :loading="busy" :loading-text="stage ? STAGE[stage] : 'Saving'" :disabled="!stripeReady" @click="save">
                <Link2 /> {{ linked ? 'Save bank account' : 'Connect bank securely' }}
            </Button>
        </template>
    </Modal>
</template>
