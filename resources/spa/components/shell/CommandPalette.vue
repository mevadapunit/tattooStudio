<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { Search, X } from 'lucide-vue-next';
import { DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';
import { auth } from '@/lib/auth';
import { confirmAction } from '@/lib/confirm';
import { openSearch, palette, pushRecent, useSearchModel } from '@/lib/search';
import Spinner from '../ui/Spinner.vue';
import SearchBody from './SearchBody.vue';

/**
 * ⌘K / Ctrl+K / "/" search dialog (tattoome-next CommandPaletteProvider + PaletteDialog).
 * Mounted once by PanelLayout. When the header search box is on screen, the shortcut focuses it instead.
 */
const router = useRouter();

function onKey(e) {
    const t = e.target;
    const typing = !!t && (t.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName));
    if ((e.key === 'k' || e.key === 'K') && (e.metaKey || e.ctrlKey)) {
        e.preventDefault();
        openSearch();
    } else if (e.key === '/' && !typing && !e.metaKey && !e.ctrlKey) {
        e.preventDefault();
        openSearch();
    }
}
onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));

const m = useSearchModel();
const body = ref(null);
async function go({ to, recent, action }) {
    if (recent) pushRecent(recent);
    m.refreshRecent();
    palette.open = false;
    m.q = '';
    if (action === 'logout') {
        if (await confirmAction({ title: 'Sign out of TattooMe?', description: "You'll need to sign in again on this device.", confirmLabel: 'Sign out', tone: 'danger' })) {
            await auth.logout().catch(() => {});
            router.replace('/sign-in');
        }
    } else if (to) router.push(to);
}
function onInputKey(e) {
    if (e.key === 'ArrowDown') (e.preventDefault(), body.value?.move(1));
    else if (e.key === 'ArrowUp') (e.preventDefault(), body.value?.move(-1));
    else if (e.key === 'Enter') (e.preventDefault(), body.value?.enter());
    else if (e.key === 'Tab' && m.scopes.length > 1) (e.preventDefault(), m.cycleScope(e.shiftKey ? -1 : 1));
}
</script>

<template>
    <DialogRoot v-model:open="palette.open">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-[70] bg-black/40 backdrop-blur-[2px] data-[state=open]:animate-fade-in" />
            <DialogContent
                :aria-describedby="undefined"
                class="fixed inset-x-0 top-0 z-[70] mx-auto flex max-h-[100dvh] w-full flex-col overflow-hidden border-b bg-popover shadow-2xl outline-none data-[state=open]:animate-pop sm:top-[12vh] sm:max-h-[min(640px,76vh)] sm:max-w-2xl sm:rounded-2xl sm:border"
            >
                <DialogTitle class="sr-only">Search</DialogTitle>
                <div class="flex min-h-0 flex-1 flex-col">
                    <div class="flex items-center gap-2.5 border-b px-4">
                        <Spinner v-if="m.loading" class="size-[18px] shrink-0 text-primary" />
                        <Search v-else class="size-[18px] shrink-0 text-muted-foreground" />
                        <input
                            v-model="m.q"
                            autofocus
                            :placeholder="m.placeholder"
                            aria-label="Search"
                            class="h-14 min-w-0 flex-1 bg-transparent text-base outline-none placeholder:text-muted-foreground/70"
                            @keydown="onInputKey"
                        />
                        <button v-if="m.q" type="button" class="grid size-7 place-items-center rounded-md text-muted-foreground hover:bg-muted" aria-label="Clear" @click="m.q = ''">
                            <X class="size-4" />
                        </button>
                        <button type="button" class="text-sm font-medium text-primary sm:hidden" @click="palette.open = false">Cancel</button>
                    </div>
                    <SearchBody ref="body" :m="m" @go="go" />
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
