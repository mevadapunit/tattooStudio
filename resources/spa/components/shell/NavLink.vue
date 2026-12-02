<script setup>
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { ExternalLink, Lock } from 'lucide-vue-next';
import { auth } from '@/lib/auth';
import { icon } from '@/lib/icons';
import { isActive } from './nav';
import Tooltip from '../ui/Tooltip.vue';

/**
 * One sidebar entry. `item.to` is a Vue page (client-side navigation); `item.href` is a Blade
 * page not ported yet (full page load).
 */
const props = defineProps({ item: { type: Object, required: true }, root: { type: String, required: true }, collapsed: Boolean });
const emit = defineEmits(['navigate']);
const route = useRoute();
const active = computed(() => Boolean(props.item.to) && isActive(route.path, props.item.to, props.root));
const Icon = computed(() => icon(props.item.icon));
// Limited Access: the item stays, with a lock; the page itself shows the upgrade prompt.
const locked = computed(() => Boolean(props.item.feature && auth.user?.plan?.locked?.includes(props.item.feature)));
</script>

<template>
    <Tooltip :content="collapsed ? (locked ? `${item.label} · upgrade to unlock` : item.label) : null" side="right">
        <component
            :is="item.to ? RouterLink : 'a'"
            :to="item.to || undefined"
            :href="item.href || undefined"
            :aria-current="active ? 'page' : undefined"
            :class="[
                'group relative flex h-8 items-center gap-2.5 rounded-lg px-2.5 text-[13px] font-medium transition-all duration-150',
                collapsed && 'size-9 justify-center px-0',
                active ? 'nav-active font-semibold text-primary' : 'text-foreground/70 hover:bg-foreground/[0.05] hover:text-foreground',
            ]"
            @click="emit('navigate')"
        >
            <span
                v-if="active && !collapsed"
                aria-hidden="true"
                class="absolute -left-3 bottom-1.5 top-1.5 w-[3px] rounded-r-full bg-primary dark:bg-gradient-to-b dark:from-primary dark:to-[oklch(0.6_0.2_300)]"
            />
            <component :is="Icon" :class="['size-4 shrink-0 transition-colors', active ? 'text-primary' : 'text-muted-foreground group-hover:text-foreground']" />
            <template v-if="!collapsed">
                <span class="truncate">{{ item.label }}</span>
                <ExternalLink v-if="item.href" aria-label="Classic page" class="ml-auto size-3 shrink-0 text-muted-foreground/0 transition-colors group-hover:text-muted-foreground/70" />
            </template>
            <Lock
                v-if="locked"
                aria-label="Upgrade to unlock"
                :class="['shrink-0 text-muted-foreground/70', collapsed ? 'absolute right-0.5 top-0.5 size-2.5' : 'ml-auto size-3.5']"
            />
        </component>
    </Tooltip>
</template>
