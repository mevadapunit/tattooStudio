<script setup>
import { ref } from 'vue';
import { Check, Copy, Download } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { copyText } from '@/lib/auth/index';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Checkbox from '@/components/ui/Checkbox.vue';

/** Backup codes, shown once: copy / download, and "I saved these" before closing. */
const props = defineProps({ codes: { type: Array, required: true }, doneLabel: { type: String, default: 'Done' } });
const emit = defineEmits(['done']);
const saved = ref(false);
const text = () => `TattooMe two-step login backup codes\nEach code works once. Keep them somewhere safe.\nCreated ${new Date().toLocaleString()}\n\n${props.codes.join('\n')}\n`;
function download() {
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([text()], { type: 'text/plain' }));
    a.download = 'tattoome-backup-codes.txt';
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
}
async function copy() {
    await copyText(props.codes.join('\n'));
    toast.success('Backup codes copied');
}
</script>

<template>
    <div class="space-y-4">
        <Alert tone="warning" title="Save your backup codes now">If you lose your phone, each code lets you sign in once. This is the only time they are shown.</Alert>
        <ol class="grid grid-cols-2 gap-2 rounded-xl border bg-muted/40 p-4 font-mono text-[15px]">
            <li v-for="c in codes" :key="c" class="tabular select-all text-center">{{ c }}</li>
        </ol>
        <div class="flex flex-wrap gap-2">
            <Button variant="outline" size="sm" @click="copy"><Copy /> Copy</Button>
            <Button variant="outline" size="sm" @click="download"><Download /> Download .txt</Button>
        </div>
        <Checkbox v-model="saved">I saved these backup codes somewhere safe.</Checkbox>
        <Button :disabled="!saved" @click="emit('done')"><Check /> {{ doneLabel }}</Button>
    </div>
</template>
