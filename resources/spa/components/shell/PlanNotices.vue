<script setup>
import { computed, ref } from 'vue';
import { Lock, X } from 'lucide-vue-next';
import Button from '../ui/Button.vue';
import { gatedRoute, UPGRADE_TO } from './plan';

/** Limited Access reminder above artist pages (tattoome-next PlanNotices); dismissible for the browser session. */
const props = defineProps({ limited: Boolean, path: { type: String, required: true }, studioAdmin: Boolean });
let initial = false;
try {
    initial = sessionStorage.getItem('tm:limited-banner') === '0';
} catch {}
const hidden = ref(initial);
const onSubscription = computed(() => props.path.startsWith(UPGRADE_TO));
const show = computed(() => props.limited && !hidden.value && !onSubscription.value && !gatedRoute(props.path));
function dismiss() {
    hidden.value = true;
    try {
        sessionStorage.setItem('tm:limited-banner', '0');
    } catch {}
}
</script>

<template>
    <div v-if="show" role="status" class="mb-5 flex items-center gap-3 rounded-xl border border-warning/40 bg-warning-soft px-3.5 py-2.5 text-[13px]">
        <Lock class="size-4 shrink-0 text-warning" />
        <p class="min-w-0 flex-1">You're on <span class="font-semibold">Limited Access</span>. Payments, Customers, Expenses, Referrals, Banners, Carousel, Travel, Meta and Comments are locked.</p>
        <Button v-if="!studioAdmin" size="xs" variant="ink" :to="UPGRADE_TO">Upgrade plan</Button>
        <button type="button" class="grid size-6 shrink-0 place-items-center rounded-md text-muted-foreground hover:bg-foreground/[0.06] hover:text-foreground" aria-label="Dismiss" @click="dismiss">
            <X class="size-3.5" />
        </button>
    </div>
</template>
