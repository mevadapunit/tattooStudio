<script setup>
import { onMounted, ref } from 'vue';
import { cn } from '@/lib/utils';

/** Segmented one-time-code input: auto-advance, backspace to previous, full-code paste, numeric keypad. */
const model = defineModel({ type: String, default: '' });
const props = defineProps({ length: { type: Number, default: 6 }, invalid: Boolean, disabled: Boolean, autofocus: Boolean });
const emit = defineEmits(['complete']);
const refs = ref([]);
const focus = (i) => refs.value[Math.max(0, Math.min(props.length - 1, i))]?.focus();

function commit(next) {
    const clean = next.replace(/\D/g, '').slice(0, props.length);
    model.value = clean;
    if (clean.length === props.length) emit('complete', clean);
    return clean;
}
function onInput(i, e) {
    const input = e.target.value.replace(/\D/g, '');
    if (!input) {
        e.target.value = model.value[i] ?? '';
        return;
    }
    if (input.length > 1) {
        const clean = commit(model.value.slice(0, i) + input);
        focus(clean.length);
        return;
    }
    const arr = Array.from({ length: props.length }, (_, k) => model.value[k] ?? '');
    arr[i] = input;
    commit(arr.join(''));
    e.target.value = input;
    focus(i + 1);
}
function onKey(i, e) {
    if (e.key === 'Backspace') {
        e.preventDefault();
        const arr = Array.from({ length: props.length }, (_, k) => model.value[k] ?? '');
        if (arr[i]) arr[i] = '';
        else if (i > 0) {
            arr[i - 1] = '';
            focus(i - 1);
        }
        model.value = arr.join('');
    } else if (e.key === 'ArrowLeft') focus(i - 1);
    else if (e.key === 'ArrowRight') focus(i + 1);
}
function onPaste(e) {
    const text = e.clipboardData?.getData('text') ?? '';
    if (!text) return;
    e.preventDefault();
    const clean = commit(text);
    focus(clean.length);
}
onMounted(() => props.autofocus && focus(0));
</script>

<template>
    <div :class="cn('flex justify-center gap-2 sm:gap-3', invalid && 'animate-shake')" role="group" aria-label="One-time code">
        <input
            v-for="(_, i) in length"
            :key="i"
            :ref="(el) => (refs[i] = el)"
            :value="model[i] ?? ''"
            :disabled="disabled"
            inputmode="numeric"
            :autocomplete="i === 0 ? 'one-time-code' : 'off'"
            :maxlength="length"
            :aria-label="`Digit ${i + 1}`"
            :aria-invalid="invalid || undefined"
            :class="
                cn(
                    'size-12 rounded-xl border border-input bg-card text-center font-mono text-xl font-bold shadow-xs outline-none transition-all sm:size-14 sm:text-2xl',
                    'focus:-translate-y-0.5 focus:border-primary focus:ring-4 focus:ring-primary/15',
                    model[i] && 'border-foreground/30',
                    invalid && 'border-danger focus:ring-danger/15',
                )
            "
            @focus="$event.target.select()"
            @input="onInput(i, $event)"
            @keydown="onKey(i, $event)"
            @paste="onPaste"
        />
    </div>
</template>
