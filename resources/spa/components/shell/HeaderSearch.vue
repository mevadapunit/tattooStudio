<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { Search, X } from 'lucide-vue-next';
import { auth } from '@/lib/auth';
import { cn } from '@/lib/utils';
import { confirmAction } from '@/lib/confirm';
import { palette, pushRecent, useSearchModel } from '@/lib/search';
import Spinner from '../ui/Spinner.vue';
import SearchBody from './SearchBody.vue';

/**
 * Header search box with attached suggestions (tattoome-next HeaderSearch). On phones it is an
 * icon that opens the full-screen ⌘K dialog.
 */
const router = useRouter();
const m = useSearchModel();
const open = ref(false);
const wrap = ref(null);
const input = ref(null);
const body = ref(null);
const mac = /Mac|iPhone|iPad/.test(navigator.platform);

function close() {
    open.value = false;
    input.value?.blur();
}
async function go({ to, recent, action }) {
    if (recent) pushRecent(recent);
    m.refreshRecent();
    close();
    m.q = '';
    if (action === 'logout') {
        if (await confirmAction({ title: 'Sign out of TattooMe?', description: "You'll need to sign in again on this device.", confirmLabel: 'Sign out', tone: 'danger' })) {
            await auth.logout().catch(() => {});
            router.replace('/sign-in');
        }
    } else if (to) router.push(to);
}
function onKey(e) {
    if (e.key === 'Escape') {
        e.preventDefault();
        if (m.q) m.q = '';
        else close();
    } else if (e.key === 'Tab' && open.value && m.scopes.length > 1) {
        e.preventDefault();
        m.cycleScope(e.shiftKey ? -1 : 1);
    } else if (e.key === 'ArrowDown') (e.preventDefault(), (open.value = true), body.value?.move(1));
    else if (e.key === 'ArrowUp') (e.preventDefault(), body.value?.move(-1));
    else if (e.key === 'Enter') (e.preventDefault(), body.value?.enter());
}

const onDown = (e) => wrap.value && !wrap.value.contains(e.target) && (open.value = false);
watch(open, (v) => (v ? document.addEventListener('pointerdown', onDown) : document.removeEventListener('pointerdown', onDown)));
onMounted(() => {
    // ⌘K focuses this box when it's visible (desktop / tablet).
    palette.header = () => {
        if (!wrap.value || wrap.value.offsetParent === null) return false;
        input.value?.focus();
        open.value = true;
        return true;
    };
});
onBeforeUnmount(() => {
    palette.header = null;
    document.removeEventListener('pointerdown', onDown);
});
</script>

<template>
    <div ref="wrap" class="relative hidden w-full md:block">
        <div :class="cn('relative z-50 flex flex-col rounded-xl transition-[background-color,box-shadow] duration-150', open && 'bg-popover shadow-[var(--shadow-pop)] ring-1 ring-[var(--card-border)]')">
            <div
                :class="
                    cn(
                        'flex h-10 items-center gap-2.5 rounded-xl px-3.5 transition-all',
                        open ? 'rounded-b-none border-b bg-transparent' : 'bg-background shadow-[inset_0_1px_2px_rgb(16_24_40/0.06)] ring-1 ring-[var(--card-border)] hover:bg-card hover:shadow-[var(--shadow-card)]',
                    )
                "
            >
                <Spinner v-if="m.loading" class="size-4 shrink-0 text-primary" />
                <Search v-else class="size-4 shrink-0 text-muted-foreground" />
                <input
                    ref="input"
                    v-model="m.q"
                    :placeholder="m.placeholder"
                    aria-label="Search"
                    class="h-full min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground/80"
                    @input="open = true"
                    @focus="open = true"
                    @keydown="onKey"
                />
                <button v-if="m.q" type="button" class="grid size-6 place-items-center rounded-md text-muted-foreground hover:bg-muted" aria-label="Clear search" @mousedown.prevent @click="m.q = ''">
                    <X class="size-3.5" />
                </button>
                <span v-else-if="!open" class="flex items-center gap-0.5">
                    <kbd class="kbd">{{ mac ? '⌘' : 'Ctrl' }}</kbd>
                    <kbd class="kbd">K</kbd>
                </span>
            </div>
            <div
                v-if="open"
                class="absolute inset-x-0 top-full flex max-h-[min(72vh,600px)] animate-pop flex-col overflow-hidden rounded-b-xl border-t-0 bg-popover shadow-[var(--shadow-pop)] ring-1 ring-[var(--card-border)] [clip-path:inset(0_-40px_-40px_-40px)]"
            >
                <SearchBody ref="body" :m="m" compact @go="go" />
            </div>
        </div>
    </div>
    <button type="button" class="grid size-9 place-items-center rounded-lg text-muted-foreground hover:bg-muted md:hidden" aria-label="Search" @click="palette.open = true">
        <Search class="size-[18px]" />
    </button>
</template>
