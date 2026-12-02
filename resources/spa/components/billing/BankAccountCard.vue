<script setup>
import { Building2, Landmark } from 'lucide-vue-next';
import Badge from '@/components/ui/Badge.vue';

/** Saved bank account: bank name, •••• last4, holder, type. Never shows full numbers. Slot: actions. */
defineProps({ bank: { type: Object, required: true }, compact: Boolean });
</script>

<template>
    <div :class="['relative overflow-hidden rounded-xl border bg-gradient-to-br from-card to-muted/40 p-4', !compact && 'sm:p-5']">
        <div class="pointer-events-none absolute -right-8 -top-10 size-36 rounded-full bg-primary/5" />
        <div class="relative flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <div class="grid size-10 shrink-0 place-items-center rounded-lg border bg-card text-primary shadow-[var(--shadow-card)]">
                    <Building2 v-if="bank.holderType === 'BUSINESS'" class="size-5" />
                    <Landmark v-else class="size-5" />
                </div>
                <div class="min-w-0">
                    <p class="truncate font-semibold">{{ bank.bankName }}</p>
                    <p class="tabular text-sm text-muted-foreground">{{ bank.accountType === 'SAVINGS' ? 'Savings' : 'Checking' }} {{ bank.last4 ?? '' }}</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-1.5">
                <Badge v-if="bank.isPrimary" tone="info">Primary</Badge>
                <slot name="actions" />
            </div>
        </div>
        <dl v-if="!compact" class="relative mt-4 grid grid-cols-2 gap-x-4 gap-y-2 text-[13px] sm:grid-cols-4">
            <div class="min-w-0">
                <dt class="text-xs text-muted-foreground">Account holder</dt>
                <dd class="truncate font-medium">{{ bank.holderName }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">Holder type</dt>
                <dd class="font-medium">{{ bank.holderType === 'BUSINESS' ? 'Business' : 'Personal' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">Routing</dt>
                <dd class="tabular font-medium">{{ bank.routing ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">Verified</dt>
                <dd class="font-medium">{{ bank.verification === 'instant' ? 'Instantly (bank login)' : 'Micro-deposits' }}</dd>
            </div>
        </dl>
    </div>
</template>
