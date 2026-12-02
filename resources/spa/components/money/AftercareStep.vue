<script setup>
import { computed, ref } from 'vue';
import { CheckCircle2, Sparkles } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { fmtDateTime } from '@/lib/format';
import Button from '@/components/ui/Button.vue';

/** The step after "tattoo finished" + "paid in full": send the aftercare instructions. */
const props = defineProps({ paymentId: { type: Number, required: true }, state: { type: Object, required: true }, name: { type: String, required: true }, email: { type: String, default: null } });
const emit = defineEmits(['sent']);
const busy = ref(false);
const sentNow = ref(null);
const sentAt = computed(() => props.state.sentAt ?? sentNow.value);
const about = computed(() => `Emails ${props.name}${props.email ? ` (${props.email})` : ''} the aftercare guide: how to wash, moisturise and protect the new tattoo while it heals, with a PDF copy attached.`);

async function go() {
    const ok = await confirmAction(
        sentAt.value
            ? { title: `Send the aftercare instructions to ${props.name} again?`, description: `They were sent on ${fmtDateTime(sentAt.value)}. ${props.name} gets the same email again.`, confirmLabel: 'Send again', tone: 'primary' }
            : { title: `Send aftercare instructions to ${props.name}?`, description: about.value, confirmLabel: 'Send aftercare', tone: 'primary' },
    );
    if (!ok) return;
    busy.value = true;
    try {
        const r = await api.post(`/money/payments/${props.paymentId}/aftercare`);
        toast.success(r.message);
        sentNow.value = new Date().toISOString();
        emit('sent');
    } catch (e) {
        toast.error(e.message);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div v-if="sentAt" class="flex flex-wrap items-center gap-x-2 gap-y-1 rounded-xl border bg-success-soft/40 px-3.5 py-2.5 text-[13px]">
        <CheckCircle2 class="size-4 shrink-0 text-success" />
        <span>Aftercare sent on <span class="font-medium">{{ fmtDateTime(sentAt) }}</span></span>
        <template v-if="state.ready">
            <span aria-hidden="true" class="text-muted-foreground">·</span>
            <Button variant="link" size="xs" :loading="busy" loading-text="Sending" :disabled="!state.email" @click="go">Send again</Button>
        </template>
    </div>
    <div v-else-if="state.ready" class="flex flex-wrap items-center gap-3 rounded-xl border border-primary/25 bg-primary-soft/40 p-3.5">
        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-primary-soft text-primary"><Sparkles class="size-4" /></span>
        <div class="min-w-0 flex-1">
            <p class="text-[13px] font-semibold">Next step: send aftercare instructions</p>
            <p class="text-xs text-muted-foreground">{{ state.email ? `The tattoo is finished and paid in full. Let ${name} know how to look after it while it heals.` : `The tattoo is finished and paid in full, but ${name} has no email address on file. Add one to send the aftercare guide.` }}</p>
        </div>
        <Button size="sm" :loading="busy" loading-text="Sending" :disabled="!state.email" :title="state.email ? about : 'This customer has no email address on file.'" @click="go"><Sparkles /> Send aftercare instructions</Button>
    </div>
</template>
