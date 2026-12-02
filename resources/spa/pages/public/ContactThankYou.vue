<script setup>
import SitePage from '@/components/public/SitePage.vue';
import ThankYouPanel from '@/components/public/ThankYouPanel.vue';

/** /thankyou (after the contact form): menu band, then the thank-you box. */
const actions = [
    { to: '/artist-profile', label: 'Home', primary: true },
    { to: '/contact-us', label: 'Send another message' },
];
</script>

<template>
    <SitePage>
        <ThankYouPanel :actions="actions">We have received your message and will get back to you soon.</ThankYouPanel>
    </SitePage>
</template>
