<script setup>
import { useAppPage } from '@/lib/site/app-pages';
import SitePage from '@/components/public/SitePage.vue';
import FieldHtml from '@/components/public/FieldHtml.vue';

/**
 * /cancel-appointment-policy (AppointmentController@cancelAppointmentPolicy). The policy text comes from
 * Admin › Site pages › Page text (Heading 2 + bullet lists), styled like the original.
 */
const { fields } = useAppPage('cancel-appointment-policy', {});
</script>

<template>
    <SitePage
        path="cancel-appointment-policy"
        title="Cancellation Policy"
        intro="Please review our cancellation policy before booking your appointment."
        width="max-w-4xl"
        fallback-description="Please review our cancellation policy before booking your appointment: deposits, rescheduling and cancellation, design and age policies."
    >
        <FieldHtml k="policy" :html="fields.policy" class="tm-policy card space-y-3 p-6 sm:p-10" />
    </SitePage>
</template>
