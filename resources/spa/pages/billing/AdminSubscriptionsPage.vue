<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Settings2 } from 'lucide-vue-next';
import PageHeader from '@/components/data/PageHeader.vue';
import Button from '@/components/ui/Button.vue';
import Tabs from '@/components/ui/Tabs.vue';
import ArtistPlanCards from '@/components/billing/ArtistPlanCards.vue';
import AuditLog from '@/components/billing/AuditLog.vue';

/** Admin › Subscriptions: artist cards + manage, and the manual-assignment audit log. */
const route = useRoute();
const router = useRouter();
// Each tab keeps its own list state in the URL, so switching tabs starts from a clean query.
const tab = computed({
    get: () => (route.query.view === 'logs' ? 'logs' : 'artists'),
    set: (v) => router.replace({ query: v === 'logs' ? { view: 'logs' } : {} }),
});
</script>

<template>
    <PageHeader title="Subscriptions" description="Artists' plans, manual assignments and free plans.">
        <template #actions>
            <Button variant="outline" size="sm" to="/admin/plans"><Settings2 /> Plans &amp; features</Button>
        </template>
    </PageHeader>
    <Tabs
        v-model="tab"
        :tabs="[
            { value: 'artists', label: 'Artists' },
            { value: 'logs', label: 'Audit log' },
        ]"
    >
        <template #artists><ArtistPlanCards /></template>
        <template #logs><AuditLog /></template>
    </Tabs>
</template>
