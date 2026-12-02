<script setup>
import { computed, ref, watch } from 'vue';
import { Mail, Sparkles } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { cn, money } from '@/lib/utils';
import { DIFFICULTY, aiPrice, fieldProps } from '@/lib/quotes';
import { useForm } from '@/composables/useForm';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';

/**
 * Provide price (first time) or offer a discounted price (second time) — the Blade quote modal.
 * Emails the customer (admin.email.quotepriceprovide) and notifies them in the app.
 */
const props = defineProps({ quote: { type: Object, required: true } });
const emit = defineEmits(['saved', 'cancel']);

const discountMode = computed(() => props.quote.can.discount);
const q = props.quote;
const form = useForm({
    estimateTime: q.estimateTime ? String(q.estimateTime) : '',
    difficultyLevel: q.difficultyLevel ?? '',
    providePrice: q.price != null ? String(q.price) : '',
    depositAmount: q.depositAmount > 0 ? String(q.depositAmount) : q.defaultDeposit ? String(q.defaultDeposit) : '',
    discountedPrice: '',
});
const v = form.values;
const ai = ref(null);

// Numbers only, one dot (as the Blade inputs).
const clean = (s) => {
    const x = String(s ?? '').replace(/[^0-9.]/g, '');
    const [a, ...b] = x.split('.');
    return b.length ? `${a}.${b.join('')}` : a;
};
for (const k of ['estimateTime', 'providePrice', 'depositAmount', 'discountedPrice']) {
    watch(() => v[k], (val) => {
        const c = clean(val);
        if (c !== val) v[k] = c;
        delete form.errors[k];
    });
}
watch(() => v.difficultyLevel, () => delete form.errors.difficultyLevel);

const price = computed(() => Number(discountMode.value ? q.price : v.providePrice) || 0);
const depositError = computed(() => (price.value > 0 && Number(v.depositAmount) > price.value ? `Deposit amount cannot be greater than the price (${money(price.value)}).` : null));
const discountError = computed(() => (Number(v.discountedPrice) > 0 && Number(v.discountedPrice) >= price.value ? `Discounted price must be less than the original price (${money(price.value)}).` : null));
const savings = computed(() => (Number(v.discountedPrice) > 0 && !discountError.value ? price.value - Number(v.discountedPrice) : 0));

function suggest() {
    let ok = true;
    if (!(Number(v.estimateTime) > 0)) {
        form.errors.estimateTime = 'Estimated time must be greater than 0';
        ok = false;
    }
    if (!v.difficultyLevel) {
        form.errors.difficultyLevel = 'Please select a difficulty level';
        ok = false;
    }
    if (ok) ai.value = aiPrice({ hours: v.estimateTime, difficulty: v.difficultyLevel, color: q.color, ageGroup: q.ageGroup });
}

const save = form.submit(async () => {
    const errs = {};
    if (!(Number(v.estimateTime) > 0)) errs.estimateTime = 'Estimated time must be greater than 0';
    if (!discountMode.value && !v.difficultyLevel) errs.difficultyLevel = 'Please select a difficulty level';
    if (!discountMode.value && v.providePrice === '') errs.providePrice = 'Enter the price.';
    if (depositError.value) errs.depositAmount = depositError.value;
    if (discountError.value) errs.discountedPrice = discountError.value;
    if (Object.keys(errs).length) {
        Object.assign(form.errors, errs);
        return;
    }
    const who = q.customer?.name ?? 'the customer';
    const disc = Number(v.discountedPrice) > 0;
    const ok = await confirmAction(
        disc
            ? { title: `Send ${money(v.discountedPrice)} to ${who}?`, description: `${who} gets an email: the price drops from ${money(price.value)} to ${money(v.discountedPrice)}. The price can't be changed after this.`, confirmLabel: 'Send discounted price', tone: 'primary' }
            : { title: `Send the price to ${who}?`, description: `One email with the price ${money(price.value)} and a booking link.`, confirmLabel: 'Send price', tone: 'primary' },
    );
    if (!ok) return;
    const res = await api.post(`/quotes/${q.id}/price`, {
        estimateTime: v.estimateTime,
        difficultyLevel: v.difficultyLevel || null,
        providePrice: discountMode.value ? null : v.providePrice,
        depositAmount: v.depositAmount === '' ? null : v.depositAmount,
        discountedPrice: discountMode.value && v.discountedPrice !== '' ? v.discountedPrice : null,
    });
    toast.success(res.message);
    emit('saved', res.data);
});
</script>

<template>
    <form novalidate class="space-y-4" @submit.prevent="save">
        <div class="grid gap-4 sm:grid-cols-2">
            <Field label="Estimated first appointment time (hours)" required :error="form.errors.estimateTime">
                <template #default="p"><Input v-bind="fieldProps(p)" v-model="v.estimateTime" inputmode="decimal" placeholder="e.g. 3" class="tabular" /></template>
            </Field>
            <Field label="Difficulty level" :required="!discountMode" :error="form.errors.difficultyLevel" :hint="discountMode ? null : 'Used for the AI price.'">
                <template #default="p">
                    <div :id="p.id" role="radiogroup" :aria-describedby="p.describedby" class="grid grid-cols-3 gap-1 rounded-lg bg-muted p-1">
                        <button
                            v-for="d in DIFFICULTY"
                            :key="d.value"
                            type="button"
                            role="radio"
                            :aria-checked="v.difficultyLevel === d.value"
                            :class="cn('h-7 rounded-md text-[13px] font-medium transition-all', v.difficultyLevel === d.value ? 'bg-card shadow-[var(--shadow-card)]' : 'text-muted-foreground hover:text-foreground')"
                            @click="v.difficultyLevel = d.value"
                        >
                            {{ d.label }}
                        </button>
                    </div>
                </template>
            </Field>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <Field label="Price" :required="!discountMode" :error="form.errors.providePrice" :hint="discountMode ? 'Already emailed to the customer.' : null">
                <template #default="p">
                    <Input v-bind="fieldProps(p)" v-model="v.providePrice" inputmode="decimal" :readonly="discountMode" :class="['tabular', discountMode && 'bg-muted/40']" placeholder="0.00">
                        <template #leading><span class="text-sm">$</span></template>
                    </Input>
                </template>
            </Field>
            <Field label="Deposit amount" hint="0 = no deposit required" :error="form.errors.depositAmount || depositError">
                <template #default="p">
                    <Input v-bind="fieldProps(p)" v-model="v.depositAmount" inputmode="decimal" class="tabular" placeholder="0.00">
                        <template #leading><span class="text-sm">$</span></template>
                    </Input>
                </template>
            </Field>
        </div>

        <div v-if="discountMode" class="animate-rise rounded-xl border border-dashed border-accent/40 bg-accent-soft/40 p-4">
            <Field label="Discounted price" :error="form.errors.discountedPrice || discountError" :hint="`Optional. Must be less than ${money(price)}; the customer gets one more email.`">
                <template #default="p">
                    <Input v-bind="fieldProps(p)" v-model="v.discountedPrice" inputmode="decimal" class="tabular" placeholder="0.00">
                        <template #leading><span class="text-sm">$</span></template>
                    </Input>
                </template>
            </Field>
            <p v-if="savings > 0" class="mt-2 text-[13px] font-medium text-success">Customer saves {{ money(savings) }}</p>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t pt-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <Button variant="ghost" size="sm" @click="suggest"><Sparkles /> Generate AI price</Button>
                <button
                    v-if="ai != null"
                    type="button"
                    class="tabular animate-pop rounded-md bg-primary-soft px-2 py-1 text-[13px] font-semibold text-primary"
                    :title="discountMode ? undefined : 'Use this price'"
                    @click="!discountMode && (v.providePrice = String(ai))"
                >
                    {{ money(ai) }}<span class="ml-1.5 text-xs font-medium opacity-80">AI price</span>
                </button>
            </div>
            <div class="flex flex-col-reverse gap-2 sm:flex-row">
                <Button v-if="discountMode" variant="outline" @click="emit('cancel')">Cancel</Button>
                <Button type="submit" :loading="form.busy" loading-text="Sending"><Mail /> {{ discountMode ? (Number(v.discountedPrice) > 0 ? 'Send discounted price' : 'Update & resend price') : 'Provide price' }}</Button>
            </div>
        </div>
        <p v-if="!discountMode" class="text-xs text-muted-foreground">The customer gets an email with the price and a booking link.</p>
    </form>
</template>
