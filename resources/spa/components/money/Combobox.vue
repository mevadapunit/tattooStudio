<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Check, ChevronsUpDown, Loader2, Search, X } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import Popover from '@/components/ui/Popover.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/**
 * Searchable single-select backed by a server search (debounced): artist and customer pickers.
 * `search(q)` resolves to [{ id, label, sub?, avatarUrl?, badge? }]. Slot #footer="{ q, close }".
 */
const props = defineProps({
    modelValue: { type: Number, default: null },
    selectedLabel: { type: String, default: null },
    search: { type: Function, required: true },
    placeholder: { type: String, default: 'Select…' },
    searchPlaceholder: { type: String, default: 'Search…' },
    emptyText: { type: String, default: 'No matches' },
    disabled: Boolean,
    invalid: Boolean,
    clearable: Boolean,
    avatars: Boolean,
    size: { type: String, default: 'md' },
    id: { type: String, default: null },
});
const emit = defineEmits(['update:modelValue', 'select']);
const open = ref(false);
const q = ref('');
const items = ref([]);
const pending = ref(false);
const active = ref(0);
const input = ref(null);
let timer = null;
let seq = 0;

async function run() {
    const mine = ++seq;
    pending.value = true;
    try {
        const rows = await props.search(q.value.trim());
        if (mine === seq) items.value = rows;
    } catch {
        if (mine === seq) items.value = [];
    } finally {
        if (mine === seq) pending.value = false;
    }
}
watch(open, (v) => {
    if (v) {
        run();
        nextTick(() => input.value?.focus());
    } else q.value = '';
});
watch(q, () => {
    active.value = 0;
    clearTimeout(timer);
    timer = setTimeout(run, 200);
});
const close = () => (open.value = false);
function pick(it) {
    emit('update:modelValue', it.id);
    emit('select', it);
    close();
}
function clear() {
    emit('update:modelValue', null);
    emit('select', null);
}
function key(e) {
    if (e.key === 'ArrowDown') (e.preventDefault(), (active.value = Math.min(active.value + 1, items.value.length - 1)));
    if (e.key === 'ArrowUp') (e.preventDefault(), (active.value = Math.max(active.value - 1, 0)));
    if (e.key === 'Enter' && items.value[active.value]) (e.preventDefault(), pick(items.value[active.value]));
}
const label = computed(() => (props.modelValue ? (props.selectedLabel ?? `#${props.modelValue}`) : props.placeholder));
</script>

<template>
    <Popover v-model:open="open" class="w-[var(--reka-popover-trigger-width)] min-w-64 p-0">
        <template #trigger>
            <button
                :id="id"
                type="button"
                :disabled="disabled"
                :aria-invalid="invalid || undefined"
                aria-haspopup="listbox"
                :class="cn('flex w-full items-center gap-2 rounded-lg border border-input bg-card px-3 text-left shadow-xs outline-none transition-[border-color,box-shadow] hover:border-foreground/25 focus:border-primary focus:ring-[3px] focus:ring-primary/15 disabled:opacity-60 aria-[invalid=true]:border-danger', size === 'sm' ? 'h-8 text-[13px]' : 'h-10 text-base sm:h-9 sm:text-sm')"
            >
                <span :class="['flex-1 truncate', !modelValue && 'text-muted-foreground/80']">{{ label }}</span>
                <span v-if="clearable && modelValue" role="button" tabindex="-1" aria-label="Clear" class="grid size-5 place-items-center rounded text-muted-foreground hover:bg-muted" @click.stop="clear"><X class="size-3" /></span>
                <ChevronsUpDown v-else class="size-4 shrink-0 text-muted-foreground" />
            </button>
        </template>
        <div class="flex items-center gap-2 border-b px-3">
            <Search class="size-4 text-muted-foreground" />
            <input ref="input" v-model="q" maxlength="80" :placeholder="searchPlaceholder" :aria-label="searchPlaceholder" class="h-10 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground/70" @keydown="key" />
            <Loader2 v-if="pending" class="size-4 animate-spin text-muted-foreground" />
        </div>
        <ul role="listbox" class="max-h-64 overflow-y-auto p-1">
            <template v-if="pending && !items.length"><li v-for="i in 4" :key="i" class="skeleton mx-1 my-1.5 h-7 rounded-md" /></template>
            <li v-else-if="!items.length" class="px-3 py-6 text-center text-[13px] text-muted-foreground">{{ emptyText }}</li>
            <li v-for="(it, i) in items" v-else :key="it.id">
                <button type="button" role="option" :aria-selected="it.id === modelValue" :class="['flex w-full items-center gap-2.5 rounded-md px-2 py-1.5 text-left text-[13px]', i === active && 'bg-muted']" @mouseenter="active = i" @click="pick(it)">
                    <UserAvatar v-if="avatars" :name="it.label" :src="it.avatarUrl" class="size-7 ring-0" />
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-1.5">
                            <span class="truncate font-medium">{{ it.label }}</span>
                            <span v-if="it.badge" class="rounded-full bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">{{ it.badge }}</span>
                        </span>
                        <span v-if="it.sub" class="block truncate text-xs text-muted-foreground">{{ it.sub }}</span>
                    </span>
                    <Check v-if="it.id === modelValue" class="size-4 text-primary" />
                </button>
            </li>
        </ul>
        <div v-if="$slots.footer" class="border-t p-1"><slot name="footer" :q="q" :close="close" /></div>
    </Popover>
</template>
