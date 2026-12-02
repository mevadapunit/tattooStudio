<script setup>
import { computed, ref } from 'vue';
import { ArrowLeft, Eye } from 'lucide-vue-next';
import { auth } from '@/lib/auth';
import { confirmAction } from '@/lib/confirm';
import Button from '../ui/Button.vue';

/** Sticky strip while an admin / sales user is signed in as someone else (tattoome-next ImpersonationBanner). */
const user = computed(() => auth.user);
const busy = ref(false);
const to = computed(() => (/sales/i.test(user.value?.revertUrl ?? '') ? 'sales' : 'admin'));
async function back() {
    if (!(await confirmAction({ title: `Stop viewing as ${user.value.name}?`, description: `You switch back to your own ${to.value} account.`, confirmLabel: `Back to ${to.value}`, tone: 'danger' }))) return;
    busy.value = true;
    window.location.assign(user.value.revertUrl);
}
</script>

<template>
    <div v-if="user?.revertUrl" class="sticky top-0 z-[45] flex items-center justify-center gap-3 bg-accent px-4 py-1.5 text-[13px] font-medium text-accent-foreground">
        <Eye class="size-4 shrink-0" />
        <span class="truncate">Viewing as <b>{{ user.name }}</b></span>
        <Button size="xs" variant="ink" :loading="busy" loading-text="Switching" @click="back"><ArrowLeft /> Back to {{ to }}</Button>
    </div>
</template>
