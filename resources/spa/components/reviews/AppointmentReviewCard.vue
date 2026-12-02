<script setup>
import { computed, ref, watch } from 'vue';
import { Star } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth';
import { fmtDate } from '@/lib/format';
import { RATING_LABEL } from '@/lib/reviews';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Stars from '@/components/reviews/Stars.vue';

/**
 * "Customer review" card on the appointment page. Only the artist (their own) and admins load it;
 * the API refuses everyone else. `version` reloads it (e.g. after "Tattoo done").
 */
const props = defineProps({ appointmentId: { type: Number, required: true }, version: { type: Number, default: 0 } });

const role = computed(() => auth.user?.role);
const allowed = computed(() => role.value === 'ADMIN' || (role.value === 'ARTIST' && !auth.user?.studioAdmin));
const base = computed(() => (role.value === 'ADMIN' ? '/admin' : '/studio'));
const data = ref(null);
const loading = ref(false);

async function load() {
    if (!allowed.value) return;
    loading.value = true;
    try {
        data.value = await api.get(`/reviews/appointment/${props.appointmentId}`);
    } catch {
        data.value = null;
    } finally {
        loading.value = false;
    }
}
watch(() => [props.appointmentId, props.version], load, { immediate: true });
const r = computed(() => data.value?.review ?? null);
</script>

<template>
    <Skeleton v-if="allowed && loading && !data" class="h-20 w-full rounded-xl" />
    <Card v-else-if="allowed && data && (data.done || r)">
        <CardBody class="space-y-2 p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="flex items-center gap-1.5 text-sm font-semibold"><Star class="size-4 text-warning" /> Customer review</p>
                <Button v-if="r" size="xs" variant="ghost" title="Opens this review in your Reviews list." :to="`${base}/reviews?reviewId=${r.id}`">All reviews</Button>
            </div>
            <p v-if="!r" class="text-[13px] text-muted-foreground">No review was asked for on this tattoo (it was finished before reviews were turned on).</p>
            <template v-else-if="r.status === 'reviewed'">
                <div class="flex items-center gap-2">
                    <Stars :rating="r.rating" />
                    <span class="text-[13px] font-medium">{{ RATING_LABEL[r.rating] }}</span>
                    <span class="ml-auto text-xs text-muted-foreground">{{ fmtDate(r.submittedAt) }}</span>
                </div>
                <p v-if="r.comment" class="whitespace-pre-line text-[13px] leading-relaxed">“{{ r.comment }}”</p>
                <p v-else class="text-[13px] text-muted-foreground">No comment, just stars.</p>
            </template>
            <p v-else-if="r.status === 'no_email'" class="text-[13px] text-muted-foreground">No email for this customer, so no review was asked for.</p>
            <p v-else-if="r.status === 'expired'" class="text-[13px] text-muted-foreground">Review requested on {{ fmtDate(r.requestedAt) }} · the link expired without a review.</p>
            <p v-else class="text-[13px] text-muted-foreground">Review requested on {{ fmtDate(r.remindedAt ?? r.requestedAt) }} · waiting for {{ r.customerName }}.</p>
        </CardBody>
    </Card>
</template>
