<script setup>
import { onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { api } from '@/lib/api';
import Loader from '@/components/ui/Loader.vue';

/** /account/invoices/:id (old "download invoice" links): starts the PDF download and returns to the list. */
const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();
onMounted(() => {
    if (/^\d{1,9}$/.test(props.id)) window.location.assign(api.url(`/customer/invoices/${props.id}/pdf`));
    router.replace('/account/invoices');
});
</script>

<template>
    <Loader />
</template>
