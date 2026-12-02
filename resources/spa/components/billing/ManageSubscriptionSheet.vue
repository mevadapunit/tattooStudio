<script setup>
import { computed, ref, watch } from 'vue';
import { Check, Gift } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import { useRequest } from '@/composables/useRequest';
import Segmented from '@/components/data/Segmented.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import DatePicker from '@/components/ui/DatePicker.vue';
import Field from '@/components/ui/Field.vue';
import Select from '@/components/ui/Select.vue';
import Sheet from '@/components/ui/Sheet.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Textarea from '@/components/ui/Textarea.vue';
import SubscriptionPill from './SubscriptionPill.vue';
import { perMonth, planIcon } from './billing';

/**
 * Admin › Manage subscription (admin.artist-subscriptions.upgrade): pick a plan and a duration
 * (1 year / custom date / number of years) plus notes. Recorded at $0, marked "assigned by admin".
 */
const props = defineProps({ artistId: { type: Number, default: null } });
const emit = defineEmits(['close', 'saved']);

const open = computed({ get: () => Boolean(props.artistId), set: (v) => !v && !form.busy && emit('close') });
const req = useRequest(() => (props.artistId ? api.get(`/billing/admin/artists/${props.artistId}`) : Promise.resolve(null)), { deps: () => props.artistId });
const d = computed(() => req.data.value);

const form = useForm({ planId: 0, durationType: 'auto', expiryDate: '', manualYears: '1', notes: '' });
watch(() => props.artistId, (id) => id && form.reset());

const tomorrow = new Date(Date.now() + 86400000);
const addYears = (n) => {
    const x = new Date();
    x.setFullYear(x.getFullYear() + n);
    return fmtDate(x);
};
const until = computed(() => (form.values.durationType === 'years' ? addYears(Number(form.values.manualYears) || 1) : form.values.durationType === 'date' ? (form.values.expiryDate ? fmtDate(form.values.expiryDate) : '—') : addYears(1)));

const save = form.submit(async (v) => {
    const r = await api.post(`/billing/admin/artists/${props.artistId}/assign`, {
        planId: v.planId,
        durationType: v.durationType,
        expiryDate: v.durationType === 'date' ? v.expiryDate : null,
        manualYears: v.durationType === 'years' ? Number(v.manualYears) : null,
        notes: v.notes || null,
    });
    toast.success(r.message);
    emit('saved');
    emit('close');
});

const granting = ref(false);
async function grantFree() {
    const ok = await confirmAction({
        title: 'Grant a free plan?',
        description: `${d.value?.artist.name ?? 'The artist'} gets the free plan with full access for 2 months. Their current plan is closed and they're emailed.`,
        confirmLabel: 'Grant free plan',
    });
    if (!ok) return;
    granting.value = true;
    try {
        const r = await api.post(`/billing/admin/artists/${props.artistId}/free-plan`, {});
        toast.success(r.message);
        emit('saved');
        emit('close');
    } catch (e) {
        toast.error(e.message);
    } finally {
        granting.value = false;
    }
}
</script>

<template>
    <Sheet v-model:open="open" title="Manage subscription" :description="d ? `${d.artist.name} · ${d.artist.email}` : null">
        <div v-if="req.loading.value" class="space-y-3">
            <Skeleton class="h-20 w-full" />
            <Skeleton v-for="i in 4" :key="i" class="h-16 w-full" />
        </div>
        <Alert v-else-if="req.error.value" tone="danger">Couldn't load this artist.</Alert>
        <form v-else-if="d" class="space-y-6" novalidate @submit.prevent="save">
            <div class="rounded-xl border bg-muted/40 p-4">
                <p class="text-xs font-medium text-muted-foreground">Current plan</p>
                <div v-if="d.current" class="mt-1 flex flex-wrap items-center gap-2">
                    <span class="font-semibold">{{ d.current.badge.label }}</span>
                    <SubscriptionPill :pill="d.current.pill" />
                    <span class="tabular text-[13px] text-muted-foreground">{{ d.current.expired ? 'Expired' : 'Expires' }} {{ fmtDate(d.current.expiresAt) }}</span>
                </div>
                <p v-else class="mt-1 font-semibold">No plan</p>
            </div>

            <Field label="Plan" :error="form.errors.planId" required>
                <div role="radiogroup" class="grid gap-2">
                    <button
                        v-for="p in d.plans"
                        :key="p.id"
                        type="button"
                        role="radio"
                        :aria-checked="form.values.planId === p.id"
                        :class="['flex items-center gap-3 rounded-xl border p-3 text-left transition-all', form.values.planId === p.id ? 'border-primary bg-primary-soft/50 ring-1 ring-primary' : 'hover:bg-muted/50']"
                        @click="form.values.planId = p.id"
                    >
                        <span :class="['grid size-9 shrink-0 place-items-center rounded-lg border', form.values.planId === p.id ? 'border-primary/30 bg-card text-primary' : 'bg-muted/50']">
                            <component :is="planIcon(p.name, p.price)" class="size-4" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2 text-sm font-semibold">
                                {{ p.name }}
                                <span v-if="d.current?.planId === p.id" class="text-xs font-normal text-muted-foreground">(current)</span>
                            </span>
                            <span class="block truncate text-xs text-muted-foreground">{{ p.description }}</span>
                        </span>
                        <span class="tabular text-sm font-semibold">{{ p.price > 0 ? `${perMonth(p.price)}/mo` : 'Free' }}</span>
                        <span :class="['grid size-5 shrink-0 place-items-center rounded-full border', form.values.planId === p.id && 'border-primary bg-primary text-primary-foreground']">
                            <Check v-if="form.values.planId === p.id" class="size-3" :stroke-width="3" />
                        </span>
                    </button>
                </div>
            </Field>

            <div v-if="form.values.planId" class="animate-rise space-y-4">
                <Field label="Duration" :error="form.errors.durationType">
                    <Segmented
                        v-model="form.values.durationType"
                        label="Duration"
                        :options="[
                            { value: 'auto', label: '1 year' },
                            { value: 'date', label: 'Custom date' },
                            { value: 'years', label: 'Number of years' },
                        ]"
                    />
                </Field>
                <Field v-if="form.values.durationType === 'date'" v-slot="f" label="Expiry date" :error="form.errors.expiryDate" required>
                    <DatePicker :id="f.id" v-model="form.values.expiryDate" :min="tomorrow" :invalid="f.invalid" />
                </Field>
                <Field v-if="form.values.durationType === 'years'" v-slot="f" label="Years" :error="form.errors.manualYears">
                    <Select :id="f.id" v-model="form.values.manualYears" :options="Array.from({ length: 10 }, (_, i) => ({ value: String(i + 1), label: `${i + 1} year${i ? 's' : ''}` }))" />
                </Field>
                <Field v-slot="f" label="Notes" hint="Visible in the audit log." :error="form.errors.notes">
                    <Textarea :id="f.id" v-model="form.values.notes" :maxlength="1000" rows="3" placeholder="Why is this plan being assigned?" />
                </Field>
                <Alert tone="info">
                    The plan runs until <strong>{{ until }}</strong>. It's recorded as $0 (no charge), doesn't auto-renew, and the current plan is cancelled.
                </Alert>
            </div>
        </form>
        <template #footer>
            <Button variant="ghost" class="sm:mr-auto" :disabled="!d" :loading="granting" @click="grantFree"><Gift /> Grant free plan</Button>
            <Button variant="outline" :disabled="form.busy" @click="emit('close')">Cancel</Button>
            <Button :loading="form.busy" loading-text="Assigning" :disabled="!form.values.planId" @click="save">Assign plan</Button>
        </template>
    </Sheet>
</template>
