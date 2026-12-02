<script setup>
import { computed } from 'vue';
import { confirmState, finishConfirm } from '@/lib/confirm';
import Button from './Button.vue';
import Modal from './Modal.vue';

/** Mounted once in App.vue; renders the dialog confirmAction() asks for. */
const open = computed({
    get: () => confirmState.open,
    set: (v) => !v && finishConfirm(false),
});
const o = computed(() => confirmState.options ?? {});
</script>

<template>
    <Modal v-model:open="open" :title="o.title ?? ''" :description="o.description">
        <template #footer>
            <Button variant="outline" @click="finishConfirm(false)">{{ o.cancelLabel ?? 'Cancel' }}</Button>
            <Button :variant="o.tone === 'danger' ? 'danger' : 'primary'" autofocus @click="finishConfirm(true)">{{ o.confirmLabel ?? 'Confirm' }}</Button>
        </template>
    </Modal>
</template>
