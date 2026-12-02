<script setup>
import { Plus } from 'lucide-vue-next';
import SitePage from '@/components/public/SitePage.vue';
import ThankYouPanel from '@/components/public/ThankYouPanel.vue';

/** /convention-thankyou (after submitting an event). */
const actions = [
    { to: '/conventions', label: 'View All Conventions', primary: true },
    { to: '/convention-form', label: 'Submit Another', icon: Plus },
];
</script>

<template>
    <SitePage>
        <ThankYouPanel :actions="actions">
            We have received your request. Our team will review the details and notify you by email once the review is complete.
        </ThankYouPanel>
    </SitePage>
</template>
