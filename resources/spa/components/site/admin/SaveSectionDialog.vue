<script setup>
import { computed, ref, watch } from 'vue';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import Modal from '@/components/ui/Modal.vue';

/** Asks for a name and stores the section in "My sections". */
const props = defineProps({ block: { type: Object, default: null } });
const emit = defineEmits(['close']);
const name = ref('');
const saving = ref(false);
watch(
    () => props.block,
    (b) => (name.value = (b?.t === 'section' && b.label) || ''),
    { immediate: true },
);
const open = computed({ get: () => !!props.block, set: (v) => !v && !saving.value && emit('close') });
const ok = computed(() => name.value.trim().length > 0);
async function save() {
    if (!ok.value || saving.value) return;
    saving.value = true;
    try {
        const r = await api.post('/site/admin/templates', { name: name.value.trim(), block: props.block });
        toast.success(r.message);
        emit('close');
    } catch (e) {
        toast.error(e.message);
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Modal v-model:open="open" title="Save as reusable section" description="It appears under My sections in the Add section library, for every page.">
        <form class="space-y-1 pb-1" @submit.prevent="save">
            <label for="section-template-name" class="block text-[12px] font-medium text-foreground/80">Name</label>
            <Input id="section-template-name" v-model="name" autofocus maxlength="80" placeholder="e.g. Booking banner" class="h-9" />
        </form>
        <template #footer>
            <Button variant="outline" :disabled="saving" @click="emit('close')">Cancel</Button>
            <Button :disabled="!ok" :loading="saving" loading-text="Saving" @click="save">Save section</Button>
        </template>
    </Modal>
</template>
