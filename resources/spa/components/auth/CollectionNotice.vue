<script setup>
import { LEGAL_LINKS } from '@/lib/auth/index';
</script>

<template>
    <p class="text-xs leading-relaxed text-muted-foreground">
        <slot>We use the details you enter here only to respond to this request.</slot>
        {{ ' ' }}<a :href="LEGAL_LINKS.privacy" target="_blank" rel="noopener" class="font-medium text-foreground/80 underline underline-offset-2 hover:text-foreground">Privacy Policy</a>
    </p>
</template>
