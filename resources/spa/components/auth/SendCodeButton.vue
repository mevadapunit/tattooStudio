<script setup>
import { Mail } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

/** "Email me a code" with a resend countdown (state from useEmailCode). */
const props = defineProps({ email: { type: Object, required: true }, label: { type: String, default: 'Email me a code' } });
const emit = defineEmits(['error']);
async function send() {
    emit('error', await props.email.send());
}
</script>

<template>
    <span v-if="email.left.value > 0" class="tabular text-[13px] text-muted-foreground">Send again in {{ email.left.value }}s</span>
    <Button v-else type="button" variant="outline" size="sm" :loading="email.sending.value" loading-text="Sending" @click="send">
        <Mail /> {{ email.sentTo.value ? 'Send a new code' : label }}
    </Button>
</template>
