<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import PageHeader from '@/components/data/PageHeader.vue';
import Tabs from '@/components/ui/Tabs.vue';
import AuditLog from '@/components/billing/AuditLog.vue';
import FailureLogs from '@/components/billing/FailureLogs.vue';
import SuccessLogs from '@/components/billing/SuccessLogs.vue';

/** Admin › Billing logs: successful payments, ACH failures and manual plan changes. */
const route = useRoute();
const router = useRouter();
const TABS = ['success', 'failures', 'audit'];
const tab = computed({
    get: () => (route.query.tab === 'failure' ? 'failures' : TABS.includes(route.query.tab) ? route.query.tab : 'success'),
    set: (v) => router.replace({ query: v === 'success' ? {} : { tab: v } }),
});
</script>

<template>
    <PageHeader title="Billing logs" description="Every subscription payment, activation, ACH failure and manual plan change." />
    <Tabs
        v-model="tab"
        :tabs="[
            { value: 'success', label: 'Successful payments' },
            { value: 'failures', label: 'Failed payments' },
            { value: 'audit', label: 'Plan changes (audit)' },
        ]"
    >
        <template #success><SuccessLogs /></template>
        <template #failures><FailureLogs /></template>
        <template #audit><AuditLog /></template>
    </Tabs>
</template>
