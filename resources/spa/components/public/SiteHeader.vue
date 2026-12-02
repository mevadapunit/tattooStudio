<script setup>
import WpHero from '@/components/site/WpHero.vue';
import WpTopBar from '@/components/site/WpTopBar.vue';

/** The website header on its own (top strip + menu band), for pages outside SiteLayout. Inside SiteLayout use <SitePage>. */
</script>

<template>
    <WpTopBar />
    <WpHero compact />
</template>
