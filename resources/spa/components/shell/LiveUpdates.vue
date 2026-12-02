<script setup>
import { onBeforeUnmount, onMounted } from 'vue';
import { bell } from '@/lib/notifications';
import { emitLiveChange } from '@/lib/live';

/**
 * Live updates for every panel (tattoome-next LiveUpdates uses Server-Sent Events; here we poll).
 * Every 20 s while the tab is visible (and when it becomes visible again) the bell summary is
 * refreshed; a new notification reloads the data on screen through lib/live.js.
 */
let timer = null;
let last = null;
async function tick() {
    if (document.visibilityState !== 'visible') return;
    await bell.refresh();
    const sig = `${bell.unread}|${bell.latest?.[0]?.id ?? ''}`;
    if (last !== null && sig !== last) emitLiveChange();
    last = sig;
}
const onVisible = () => document.visibilityState === 'visible' && tick();
onMounted(() => {
    tick();
    timer = setInterval(tick, 20_000);
    document.addEventListener('visibilitychange', onVisible);
});
onBeforeUnmount(() => {
    clearInterval(timer);
    document.removeEventListener('visibilitychange', onVisible);
});
</script>

<template><span hidden /></template>
