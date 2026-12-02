<script setup>
import { computed } from 'vue';
import { BriefcaseBusiness, ConciergeBell, Palette, ShieldCheck, UserRound } from 'lucide-vue-next';
import { auth } from '@/lib/auth';
import { PANEL, panelKey } from './nav';
import Tooltip from '../ui/Tooltip.vue';

/** "Which panel am I in": sits between the logo and the navigation. */
defineProps({ collapsed: Boolean });
const ICON = { ADMIN: ShieldCheck, ARTIST: Palette, SALES: BriefcaseBusiness, STUDIO_ADMIN: ConciergeBell, CUSTOMER: UserRound };
const key = computed(() => panelKey(auth.user));
const meta = computed(() => PANEL[key.value]);
</script>

<template>
    <Tooltip v-if="collapsed" :content="`${meta.label} · ${auth.user?.name ?? ''}`" side="right">
        <div class="flex justify-center" :aria-label="meta.label">
            <span :class="['grid size-8 shrink-0 place-items-center rounded-lg shadow-sm', meta.tint]"><component :is="ICON[key]" class="size-4" /></span>
        </div>
    </Tooltip>
    <div v-else class="flex items-center gap-2.5 rounded-xl border border-[var(--card-border)] bg-card/70 px-2.5 py-2 shadow-[var(--shadow-card)] backdrop-blur-sm">
        <span :class="['grid size-8 shrink-0 place-items-center rounded-lg shadow-sm', meta.tint]"><component :is="ICON[key]" class="size-4" /></span>
        <div class="min-w-0 flex-1 leading-tight">
            <p class="truncate text-[13px] font-semibold">{{ meta.label }}</p>
            <p class="truncate text-[11.5px] text-muted-foreground">{{ auth.user?.name }}</p>
        </div>
    </div>
</template>
