<script setup>
import { ref, watch } from 'vue';
import { CalendarClock } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import { changed, fmtWall, hoursLabel, shopNow } from '@/lib/appointments';
import Button from '@/components/ui/Button.vue';
import DateInput from '@/components/ui/DateInput.vue';
import Field from '@/components/ui/Field.vue';
import Modal from '@/components/ui/Modal.vue';
import Textarea from '@/components/ui/Textarea.vue';
import SlotPicker from './SlotPicker.vue';

/** Quick reschedule: new date + start time; the session keeps its length. The customer is emailed. */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ appt: { type: Object, required: true } });

const today = shopNow().day;
const form = useForm({ date: today, time: '', reason: '' });
const hours = ref(1);

watch(open, (v) => {
    if (!v) return;
    form.reset({ date: props.appt.day && props.appt.day >= today ? props.appt.day : today, time: '', reason: '' });
    hours.value = props.appt.quote?.estimateTime >= 0.5 ? props.appt.quote.estimateTime : props.appt.durationHours || 1;
});

const submit = form.submit(async (v) => {
    if (!v.time) {
        form.errors.time = 'Pick a time slot.';
        return;
    }
    const res = await api.post(`/appointments/${props.appt.id}/reschedule`, { ...v, reason: v.reason || null });
    toast.success(res.message);
    changed();
    open.value = false;
});
</script>

<template>
    <Modal v-model:open="open" title="Reschedule appointment" :description="`Currently ${fmtWall(appt.startAt)}. The customer is emailed the new time.`">
        <div class="space-y-4">
            <Field v-slot="{ id, invalid }" label="New date" required :error="form.errors.date" :hint="`Session length stays ${hoursLabel(hours)}.`">
                <DateInput :id="id" v-model="form.values.date" :invalid="invalid" :min="today" @update:model-value="form.values.time = ''" />
            </Field>
            <Field label="New start time" required :error="form.errors.time">
                <SlotPicker v-model="form.values.time" :date="form.values.date" :duration="Number(hours)" :artist-id="appt.artist?.id ?? null" :exclude-id="appt.id" :invalid="Boolean(form.errors.time)" />
            </Field>
            <Field v-slot="{ id, invalid }" label="Reason (optional)" :error="form.errors.reason">
                <Textarea :id="id" v-model="form.values.reason" :invalid="invalid" :maxlength="500" rows="2" class="min-h-16" />
            </Field>
        </div>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="open = false">Keep current time</Button>
            <Button :loading="form.busy" loading-text="Rescheduling" @click="submit"><CalendarClock /> Reschedule</Button>
        </template>
    </Modal>
</template>
