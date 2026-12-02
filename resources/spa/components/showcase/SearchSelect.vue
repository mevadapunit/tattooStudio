<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Check, ChevronDown, Search, X } from 'lucide-vue-next';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/**
 * Searchable select for long lists (artists, customers, styles…). v-model is the value string ('' = none).
 * options: [{ value, label, hint?, avatarUrl? }]. With `remote`, typing emits `search` (debounced) and
 * the parent replaces `options`; otherwise the list is filtered here.
 */
const model = defineModel({ type: [String, Number], default: '' });
const props = defineProps({
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: 'Select…' },
    searchPlaceholder: { type: String, default: 'Search…' },
    loading: Boolean,
    clearable: Boolean,
    avatars: Boolean,
    remote: Boolean,
    disabled: Boolean,
    invalid: Boolean,
    id: { type: String, default: undefined },
    /** Label to show for the current value when it isn't in `options` (remote lists). */
    currentLabel: { type: String, default: null },
});
const emit = defineEmits(['search', 'change']);

const open = ref(false);
const q = ref('');
const input = ref(null);
const current = computed(() => props.options.find((o) => String(o.value) === String(model.value)) ?? (model.value && props.currentLabel ? { label: props.currentLabel } : null));
const shown = computed(() => {
    const s = q.value.trim().toLowerCase();
    const list = props.remote || !s ? props.options : props.options.filter((o) => o.label.toLowerCase().includes(s) || o.hint?.toLowerCase().includes(s));
    return list.slice(0, 200);
});

let timer = null;
watch(q, (v) => {
    if (!props.remote) return;
    clearTimeout(timer);
    timer = setTimeout(() => emit('search', v.trim()), 250);
});
watch(open, (v) => {
    if (v) {
        if (props.remote) emit('search', q.value.trim());
        nextTick(() => input.value?.focus());
    } else q.value = '';
});

function pick(o) {
    model.value = String(o.value);
    emit('change', o);
    open.value = false;
}
function clear() {
    model.value = '';
    emit('change', null);
}
</script>

<template>
    <PopoverRoot v-model:open="open">
        <PopoverTrigger as-child :disabled="disabled">
            <button
                :id="id"
                type="button"
                :disabled="disabled"
                :aria-invalid="invalid || undefined"
                :class="[
                    'flex h-10 w-full items-center gap-2 rounded-lg border border-input bg-card px-3 text-left text-base shadow-xs outline-none transition-[border-color,box-shadow] hover:border-foreground/25 focus-visible:border-primary focus-visible:ring-[3px] focus-visible:ring-primary/15 disabled:cursor-not-allowed disabled:opacity-60 sm:h-9 sm:text-sm',
                    invalid && 'border-danger',
                ]"
            >
                <UserAvatar v-if="current && avatars" :name="current.label" :src="current.avatarUrl" class="size-5 ring-0" />
                <span :class="['flex-1 truncate', !current && 'text-muted-foreground/80']">{{ current ? current.label : loading ? 'Loading…' : placeholder }}</span>
                <span v-if="clearable && current && !disabled" role="button" tabindex="-1" aria-label="Clear" class="grid size-5 place-items-center rounded text-muted-foreground hover:bg-muted" @click.stop="clear">
                    <X class="size-3" />
                </span>
                <ChevronDown v-else class="size-4 shrink-0 text-muted-foreground" />
            </button>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent align="start" :side-offset="6" :collision-padding="12" class="popover-surface z-50 w-[var(--reka-popover-trigger-width)] min-w-64 p-1">
                <div class="flex items-center gap-2 border-b px-2 pb-1.5 pt-1">
                    <Search class="size-4 shrink-0 text-muted-foreground" />
                    <input
                        ref="input"
                        v-model="q"
                        maxlength="100"
                        :placeholder="searchPlaceholder"
                        class="h-8 w-full bg-transparent text-base outline-none placeholder:text-muted-foreground sm:text-[13px]"
                        @keydown.enter.prevent="shown[0] && pick(shown[0])"
                    />
                </div>
                <div class="scrollbar-pretty max-h-64 overflow-y-auto pt-1">
                    <p v-if="!shown.length" class="px-2 py-6 text-center text-[13px] text-muted-foreground">{{ loading ? 'Loading…' : 'No matches' }}</p>
                    <button
                        v-for="o in shown"
                        :key="o.value"
                        type="button"
                        class="flex min-h-8 w-full items-center gap-2 rounded-md px-2 py-1 text-left text-[13px] hover:bg-muted focus-visible:bg-muted focus-visible:outline-none"
                        @click="pick(o)"
                    >
                        <UserAvatar v-if="avatars" :name="o.label" :src="o.avatarUrl" class="size-6 ring-0" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate">{{ o.label }}</span>
                            <span v-if="o.hint" class="block truncate text-xs text-muted-foreground">{{ o.hint }}</span>
                        </span>
                        <Check v-if="String(o.value) === String(model)" class="size-4 shrink-0 text-primary" />
                    </button>
                </div>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
