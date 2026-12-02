<script setup>
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { useRequest } from '@/composables/useRequest';
import { quoteJourney } from '@/lib/customer/journey';
import PageHeader from '@/components/data/PageHeader.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import BookingJourney from '@/components/customer/BookingJourney.vue';
import PageSkeleton from '@/components/customer/PageSkeleton.vue';
import QuoteActionButton from '@/components/customer/QuoteActionButton.vue';
import QuoteDetailBody from '@/components/customer/QuoteDetailBody.vue';

/** /account/quotes/:id (id or booking identifier, so old "view booked appointment" links land here). */
const props = defineProps({ id: { type: String, required: true } });
const r = useRequest(() => api.get(`/customer/quotes/${encodeURIComponent(props.id)}`), { deps: () => props.id });
</script>

<template>
    <PageSkeleton v-if="r.loading.value && !r.data.value" />
    <div v-else-if="!r.data.value" class="card">
        <EmptyState :title="r.error.value?.status === 404 ? 'Quote not found' : 'Couldn\'t load this quote'" :body="r.error.value?.message">
            <template #action><Button variant="outline" to="/account/quotes">Back to my quotes</Button></template>
        </EmptyState>
    </div>
    <div v-else>
        <PageHeader :back="{ to: '/account/quotes', label: 'My quotes' }" :title="r.data.value.designName || 'Quote'" :description="`Requested ${fmtDate(r.data.value.createdAt)}`">
            <template #actions><QuoteActionButton :q="r.data.value" size="md" /></template>
        </PageHeader>
        <BookingJourney :journey="quoteJourney(r.data.value, r.data.value.artist?.name)" />
        <Card>
            <CardHeader title="Quote details" />
            <CardBody><QuoteDetailBody :q="r.data.value" wide /></CardBody>
        </Card>
    </div>
</template>
