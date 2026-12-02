<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { useRouter } from 'vue-router';

/**
 * Thin top progress bar for client navigations (tattoome-next ui/navigation-progress): starts when a
 * route change begins, trickles toward 90%, completes when it resolves. Mounted once in App.vue.
 */
const router = useRouter();
const progress = ref(0);
const visible = ref(false);
let trickle = null;
let hide = null;

const offBefore = router.beforeEach((to, from) => {
    if (to.path === from.path || !from.matched.length) return;
    clearTimeout(hide);
    clearInterval(trickle);
    visible.value = true;
    progress.value = 12;
    trickle = setInterval(() => (progress.value = progress.value < 90 ? progress.value + (90 - progress.value) * 0.12 : progress.value), 200);
});
const done = () => {
    if (!visible.value) return;
    clearInterval(trickle);
    progress.value = 100;
    hide = setTimeout(() => {
        visible.value = false;
        progress.value = 0;
    }, 260);
};
const offAfter = router.afterEach(done);
const offError = router.onError(done);
onBeforeUnmount(() => {
    offBefore();
    offAfter();
    offError?.();
    clearInterval(trickle);
    clearTimeout(hide);
});
</script>

<template>
    <div aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 z-[90] h-0.5">
        <div class="h-full bg-primary shadow-[0_0_10px_var(--primary)] transition-[width,opacity] duration-200 ease-out" :style="{ width: `${progress}%`, opacity: visible ? 1 : 0 }" />
    </div>
</template>
