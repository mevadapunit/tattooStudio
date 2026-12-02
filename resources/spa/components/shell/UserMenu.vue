<script setup>
import { computed, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { ChevronDown, LogOut, Undo2 } from 'lucide-vue-next';
import { DropdownMenuContent, DropdownMenuItem, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuSeparator, DropdownMenuTrigger } from 'reka-ui';
import { auth, ROLE_LABEL } from '@/lib/auth';
import { confirmAction } from '@/lib/confirm';
import { icon } from '@/lib/icons';
import ThemeSwitch from '../ui/ThemeSwitch.vue';
import UserAvatar from '../ui/UserAvatar.vue';

const router = useRouter();
const user = computed(() => auth.user);
const roleLabel = computed(() => (user.value.studioAdmin ? 'Front desk' : ROLE_LABEL[user.value.role]));
const signingOut = ref(false);

async function signOut() {
    if (!(await confirmAction({ title: 'Sign out of TattooMe?', description: "You'll need to sign in again on this device.", confirmLabel: 'Sign out', tone: 'danger' }))) return;
    signingOut.value = true;
    await auth.logout().catch(() => {});
    router.replace('/sign-in');
}
</script>

<template>
    <DropdownMenuRoot>
        <DropdownMenuTrigger
            :aria-label="`Account menu: ${user.name}, ${roleLabel}`"
            class="group flex items-center gap-2 rounded-full p-0.5 outline-none transition-colors hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-primary/20 data-[state=open]:bg-muted sm:border sm:border-[var(--card-border)] sm:bg-card/70 sm:py-1 sm:pl-1 sm:pr-3 sm:shadow-[var(--shadow-card)]"
        >
            <UserAvatar :name="user.name" :src="user.avatarUrl" class="size-8 ring-0" />
            <span class="hidden min-w-0 text-left leading-tight sm:block">
                <span class="block max-w-[150px] truncate text-[13px] font-semibold">{{ user.name }}</span>
                <span class="block max-w-[150px] truncate text-[11px] text-muted-foreground">{{ roleLabel }}</span>
            </span>
            <ChevronDown class="hidden size-3.5 text-muted-foreground transition-transform group-data-[state=open]:rotate-180 sm:block" />
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent align="end" :side-offset="8" class="popover-surface w-64 p-1.5">
                <div class="flex items-center gap-3 px-2 py-2">
                    <UserAvatar :name="user.name" :src="user.avatarUrl" class="size-9 ring-0" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold">{{ user.name }}</p>
                        <p class="truncate text-xs text-muted-foreground">{{ user.email }}</p>
                    </div>
                </div>
                <div class="px-2 pb-2">
                    <span class="inline-flex rounded-md bg-primary-soft px-1.5 py-0.5 text-[11px] font-medium text-primary">{{ roleLabel }}</span>
                </div>
                <DropdownMenuSeparator class="-mx-1.5 my-1 h-px bg-border" />
                <DropdownMenuItem v-for="l in user.nav.account" :key="l.href || l.to" as-child>
                    <component :is="l.to ? RouterLink : 'a'" :to="l.to || undefined" :href="l.href || undefined" class="flex h-8 items-center gap-2.5 rounded-md px-2 text-[13px] outline-none data-[highlighted]:bg-muted">
                        <component :is="icon(l.icon)" class="size-4 text-muted-foreground" /> {{ l.label }}
                    </component>
                </DropdownMenuItem>
                <div class="flex items-center justify-between px-2 py-1.5 text-[13px]">
                    <span>Theme</span>
                    <ThemeSwitch />
                </div>
                <DropdownMenuSeparator class="-mx-1.5 my-1 h-px bg-border" />
                <DropdownMenuItem v-if="user.revertUrl" as-child>
                    <a :href="user.revertUrl" class="flex h-8 items-center gap-2.5 rounded-md px-2 text-[13px] outline-none data-[highlighted]:bg-muted">
                        <Undo2 class="size-4 text-muted-foreground" /> Back to my account
                    </a>
                </DropdownMenuItem>
                <DropdownMenuItem
                    v-else
                    class="flex h-8 cursor-pointer items-center gap-2.5 rounded-md px-2 text-[13px] text-danger outline-none data-[highlighted]:bg-danger-soft"
                    @select="signOut"
                >
                    <LogOut :class="['size-4', signingOut && 'animate-pulse']" /> {{ signingOut ? 'Signing out…' : 'Sign out' }}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
