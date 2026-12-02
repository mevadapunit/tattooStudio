<script setup>
import { RouterView } from 'vue-router';
import { TooltipProvider } from 'reka-ui';
import SiteFrame from '@/components/site/SiteFrame.vue';

/**
 * Layout of the app's public pages (tattoome-next app/(site)/layout.tsx): the tattoome.net frame (top strip,
 * footer, theme) around the page. Each page draws its banner (with the menu) and content with <SitePage>;
 * pages that draw their own header use <SitePage> without a title (menu band only).
 */
</script>

<template>
    <TooltipProvider :delay-duration="200">
        <SiteFrame variant="site"><RouterView /></SiteFrame>
    </TooltipProvider>
</template>
