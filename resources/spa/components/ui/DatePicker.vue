<script setup>
import { computed, ref } from 'vue';
import { format } from 'date-fns';
import { CalendarDays, X } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { isoDay } from '@/lib/format';
import Calendar from './Calendar.vue';
import Popover from './Popover.vue';

/**
 * Single date in a popover calendar (tattoome-next DatePicker). v-model is "yyyy-MM-dd" or "".
 * `min` / `max` are Dates (or "yyyy-MM-dd"). `birth` = 18+ birth date picker (BirthDatePicker).
 */
const model = defineModel({ type: String, default: '' });
const props = defineProps({
    placeholder: { type: String, default: null },
    disabled: Boolean,
    min: { type: [Date, String], default: null },
    max: { type: [Date, String], default: null },
    clearable: Boolean,
    invalid: Boolean,
    birth: Boolean,
    id: { type: String, default: null },
    class: { type: [String, Array, Object], default: null },
});
const open = ref(false);
const parse = (v) => {
    if (!v) return null;
    if (v instanceof Date) return v;
    const [y, m, d] = String(v).slice(0, 10).split('-').map(Number);
    return new Date(y, m - 1, d);
};
const selected = computed(() => parse(model.value));
const now = new Date();
const minD = computed(() => (props.birth ? new Date(1920, 0, 1) : parse(props.min)));
const maxD = computed(() => (props.birth ? new Date(now.getFullYear() - 18, now.getMonth(), now.getDate()) : parse(props.max)));
const initial = computed(() => selected.value ?? (maxD.value && maxD.value < now ? maxD.value : minD.value && minD.value > now ? minD.value : null));
const ph = computed(() => props.placeholder ?? (props.birth ? 'Select your birth date' : 'Pick a date'));
function pick(d) {
    model.value = d ? isoDay(d) : '';
    open.value = false;
}
</script>

<template>
    <Popover v-model:open="open">
        <template #trigger>
            <button
                :id="id"
                type="button"
                :disabled="disabled"
                :aria-invalid="invalid || undefined"
                :class="
                    cn(
                        'flex h-10 w-full items-center gap-2 rounded-lg border border-input bg-card px-3 text-left text-base shadow-xs outline-none transition-[border-color,box-shadow] hover:border-foreground/25 focus:border-primary focus:ring-[3px] focus:ring-primary/15 disabled:opacity-60 aria-[invalid=true]:border-danger sm:h-9 sm:text-sm',
                        props.class,
                    )
                "
            >
                <CalendarDays class="size-4 shrink-0 text-muted-foreground" />
                <span :class="cn('flex-1 truncate', !selected && 'text-muted-foreground/80')">{{ selected ? format(selected, 'MMM d, yyyy') : ph }}</span>
                <span
                    v-if="clearable && selected"
                    role="button"
                    tabindex="-1"
                    aria-label="Clear date"
                    class="grid size-5 place-items-center rounded text-muted-foreground hover:bg-muted"
                    @click.stop="model = ''"
                >
                    <X class="size-3" />
                </span>
            </button>
        </template>
        <Calendar :model-value="selected" :default-month="initial" :min="minD" :max="maxD" dropdowns :end-year="maxD ? maxD.getFullYear() : now.getFullYear() + 3" @select="pick" />
    </Popover>
</template>
