<script setup>
import { RouterView } from 'vue-router';
import SiteFrame from './SiteFrame.vue';

/** Layout of the tattoome.net pages (home, content pages, conventions): always light, as on the original. */
</script>

<template>
    <SiteFrame variant="wp" :bridge="false"><RouterView /></SiteFrame>
</template>
