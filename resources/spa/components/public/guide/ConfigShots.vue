<script setup>
import Hl from './Hl.vue';
import Shot from './Shot.vue';

const SHOTS = [
    { n: 39, tag: 'Config · App ID', name: 'FACEBOOK APP ID', placeholder: 'Paste your App ID here' },
    { n: 40, tag: 'Config · App Secret', name: 'FACEBOOK APP SECRET', placeholder: 'Paste your App Secret here' },
    { n: 41, tag: 'Config · Access Token', name: 'ACCESS TOKEN', placeholder: 'Paste your Access Token here' },
];
</script>

<template>
    <div class="grid gap-4 md:grid-cols-3">
        <Shot v-for="s in SHOTS" :key="s.n" :n="s.n" :tag="s.tag" class="mt-0">
            <b class="block font-mono text-xs text-foreground">{{ s.name }}</b>
            <span class="my-1.5 block rounded-md border border-dashed bg-card px-2 py-1 text-xs">{{ s.placeholder }}</span>
            <span v-if="s.n === 39" class="block">Found in <Hl>App Settings → Basic</Hl></span>
            <span v-else-if="s.n === 40" class="block">Click <Hl>Show</Hl> to reveal it</span>
            <span v-else class="block">The token box in Graph API Explorer</span>
        </Shot>
    </div>
</template>
