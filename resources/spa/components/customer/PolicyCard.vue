<script setup>
import { ShieldCheck } from 'lucide-vue-next';
import { CANCELLATION_POLICY } from '@/lib/customer/constants';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';

/** Cancellation & deposit policy card (booking, deposit, reschedule and cancel pages). */
defineProps({ compact: Boolean });
</script>

<template>
    <Card>
        <div class="border-b px-5 py-4">
            <h2 class="inline-flex items-center gap-2 text-[15px] font-semibold"><ShieldCheck class="size-4 text-success" /> Cancellation &amp; deposit policy</h2>
        </div>
        <CardBody :class="['pt-4', compact && 'py-3']">
            <ul class="space-y-2 text-[13px] text-muted-foreground">
                <li v-for="line in compact ? CANCELLATION_POLICY.slice(0, 4) : CANCELLATION_POLICY" :key="line" class="flex gap-2">
                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-muted-foreground/50" />
                    <span>{{ line }}</span>
                </li>
            </ul>
        </CardBody>
    </Card>
</template>
