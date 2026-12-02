<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { cn } from '@/lib/utils';

// WordPress forms that needed its backend (contact form, WooCommerce basket, sign-up forms) point to the working pages.
const TARGET = {
    contact: { text: "Send us a message and we'll get back to you.", href: '/contact-us', label: 'Contact us' },
    cart: { text: 'Questions? Get in touch with the TattooMe team.', href: '/contact-us', label: 'Contact us' },
    shop: { text: "To order, contact us with the item and size you'd like.", href: '/contact-us', label: 'Contact us to order' },
    form: { text: 'Use the form on our contact page.', href: '/contact-us', label: 'Open the form' },
};
const props = defineProps({ kind: { type: String, default: 'form' }, class: { type: String, default: '' } });
const t = computed(() => TARGET[props.kind] ?? TARGET.form);
</script>

<template>
    <div :class="cn('mb-6 rounded-md border border-[#e5e5e5] bg-[#fafafa] p-5 text-center', props.class)">
        <p class="mb-3">{{ t.text }}</p>
        <RouterLink :to="t.href" class="inline-flex items-center justify-center rounded-[4px] bg-[#0d0d0d] px-6 py-3 text-white transition-opacity hover:opacity-85">{{ t.label }}</RouterLink>
    </div>
</template>
