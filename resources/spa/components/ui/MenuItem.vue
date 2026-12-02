<script setup>
import { RouterLink } from 'vue-router';
import { DropdownMenuItem } from 'reka-ui';

/** Item in RowMenu. `to` (SPA), `href` (link) or @select. tone="danger" for destructive actions. */
defineProps({ icon: { type: [Object, Function], default: null }, to: { type: [String, Object], default: null }, href: { type: String, default: null }, tone: { type: String, default: null }, disabled: Boolean });
const emit = defineEmits(['select']);
</script>

<template>
    <DropdownMenuItem :disabled="disabled" :as-child="Boolean(to || href)" @select="emit('select', $event)">
        <component
            :is="to ? RouterLink : href ? 'a' : 'div'"
            :to="to || undefined"
            :href="href || undefined"
            :class="[
                'flex h-8 cursor-pointer select-none items-center gap-2.5 rounded-md px-2 text-[13px] outline-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50',
                tone === 'danger' ? 'text-danger data-[highlighted]:bg-danger-soft' : 'data-[highlighted]:bg-muted',
            ]"
        >
            <component :is="icon" v-if="icon" :class="['size-4', tone === 'danger' ? '' : 'text-muted-foreground']" />
            <slot />
        </component>
    </DropdownMenuItem>
</template>
