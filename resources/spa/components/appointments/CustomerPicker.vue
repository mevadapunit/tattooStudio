<script setup>
import { ref, watch } from 'vue';
import { Search, X } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtPhone } from '@/lib/appointments';
import Input from '@/components/ui/Input.vue';
import Spinner from '@/components/ui/Spinner.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/**
 * "Search by name, email or phone" with results underneath (customers in the user's scope).
 * v-model = { id, name, email, phone } | null. `locked` = customer already decided (copy / edit).
 * `compact` = small filter version (calendar), `withAppointments` = only customers with bookings.
 */
const model = defineModel({ type: Object, default: null });
const props = defineProps({ id: { type: String, default: undefined }, invalid: Boolean, disabled: Boolean, locked: Boolean, compact: Boolean, withAppointments: Boolean, placeholder: { type: String, default: 'Name, email or phone number' } });

const q = ref('');
const results = ref(null);
const busy = ref(false);
let timer = null;
let seq = 0;

watch(q, (v) => {
    clearTimeout(timer);
    const term = v.trim();
    if (term.length < 2) {
        results.value = null;
        return;
    }
    timer = setTimeout(async () => {
        const mine = ++seq;
        busy.value = true;
        try {
            const res = await api.get('/appointments/customers', { q: term, withAppointments: props.withAppointments ? 1 : undefined });
            if (mine === seq) results.value = res;
        } catch {
            if (mine === seq) results.value = [];
        } finally {
            if (mine === seq) busy.value = false;
        }
    }, 250);
});

function pick(c) {
    model.value = c;
    q.value = '';
    results.value = null;
}
const line = (c) => [c.email, c.phone ? fmtPhone(c.phone) : null].filter(Boolean).join(' · ');
</script>

<template>
    <div v-if="model" :id="id" :class="['flex items-center gap-3 rounded-xl border-2 border-primary bg-primary-soft/50', compact ? 'h-9 rounded-lg border px-2' : 'p-3']">
        <UserAvatar :name="model.name" :class="compact ? 'size-6 ring-0' : 'size-9 ring-0'" />
        <span class="min-w-0 flex-1">
            <span :class="['block truncate font-semibold', compact ? 'text-[13px]' : 'text-sm']">{{ model.name }}</span>
            <span v-if="!compact" class="block truncate text-xs text-muted-foreground">{{ line(model) }}</span>
        </span>
        <button v-if="!locked" type="button" class="text-[13px] font-medium text-primary hover:underline" :aria-label="compact ? 'Clear customer filter' : undefined" @click="model = null">
            <X v-if="compact" class="size-4" />
            <template v-else>Change</template>
        </button>
    </div>
    <div v-else class="relative space-y-2">
        <Input :id="id" v-model="q" :invalid="invalid" :disabled="disabled" :placeholder="placeholder" autocomplete="off" maxlength="100" :class="compact ? '' : 'h-11 text-base sm:h-11'">
            <template #leading><Search class="size-4" /></template>
            <template v-if="busy" #trailing><Spinner class="size-4" /></template>
        </Input>
        <div v-if="results" :class="['scrollbar-pretty max-h-64 space-y-1 overflow-y-auto', compact && 'popover-surface absolute inset-x-0 top-full z-30 mt-1 p-1']" aria-live="polite">
            <template v-if="results.length">
                <button
                    v-for="c in results"
                    :key="c.id"
                    type="button"
                    :class="['flex w-full items-center gap-2.5 rounded-lg p-2.5 text-left transition-colors hover:bg-primary-soft/40', !compact && 'border hover:border-primary']"
                    @click="pick(c)"
                >
                    <UserAvatar :name="c.name" class="size-8 ring-0" />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[13px] font-medium">{{ c.name }}</span>
                        <span class="block truncate text-xs text-muted-foreground">{{ line(c) }}</span>
                    </span>
                </button>
            </template>
            <p v-else class="rounded-lg bg-muted p-2.5 text-[13px] text-muted-foreground">No customer found for “{{ q.trim() }}”. Customers appear once they've quoted, booked or been added.</p>
        </div>
    </div>
</template>
