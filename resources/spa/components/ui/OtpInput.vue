<script setup>
import { computed, ref } from 'vue';
import { cn } from '@/lib/utils';

/**
 * Segmented one-time-code input (tattoome-next ui/otp-input): auto-advance, backspace to previous,
 * full-code paste, SMS/email autofill, numeric keypad on phones.
 * v-model is the code string; `complete` fires with the full code.
 */
const model = defineModel({ type: String, default: '' });
const props = defineProps({ length: { type: Number, default: 6 }, invalid: Boolean, disabled: Boolean, autofocus: Boolean });
const emit = defineEmits(['complete']);
const refs = ref([]);
const digits = computed(() => Array.from({ length: props.length }, (_, i) => model.value?.[i] ?? ''));

const focus = (i) => refs.value[Math.max(0, Math.min(props.length - 1, i))]?.focus();
function commit(next) {
    const clean = String(next).replace(/\D/g, '').slice(0, props.length);
    model.value = clean;
    if (clean.length === props.length) emit('complete', clean);
    return clean;
}
function onInput(e, i) {
    const input = e.target.value.replace(/\D/g, '');
    e.target.value = digits.value[i];
    if (!input) return;
    if (input.length > 1) {
        // Autofill / paste into one box delivers the whole code (or the old digit + the new one).
        const code = input.length >= props.length ? input : null;
        if (code) return focus(commit(code).length);
        const arr = digits.value.slice();
        arr[i] = input.slice(-1);
        commit(arr.join(''));
        return focus(i + 1);
    }
    const arr = digits.value.slice();
    arr[i] = input;
    commit(arr.join(''));
    focus(i + 1);
}
function onKeydown(e, i) {
    if (e.key === 'Backspace') {
        e.preventDefault();
        const arr = digits.value.slice();
        if (arr[i]) arr[i] = '';
        else if (i > 0) {
            arr[i - 1] = '';
            focus(i - 1);
        }
        model.value = arr.join('').slice(0, props.length);
    } else if (e.key === 'ArrowLeft') focus(i - 1);
    else if (e.key === 'ArrowRight') focus(i + 1);
}
function onPaste(e) {
    e.preventDefault();
    focus(commit(e.clipboardData.getData('text')).length);
}
</script>

<template>
    <div :class="cn('flex justify-center gap-2 sm:gap-3', invalid && 'animate-shake')" role="group" aria-label="One-time code">
        <input
            v-for="(d, i) in digits"
            :key="i"
            :ref="(el) => (refs[i] = el)"
            :value="d"
            :disabled="disabled"
            :autofocus="autofocus && i === 0"
            inputmode="numeric"
            :autocomplete="i === 0 ? 'one-time-code' : 'off'"
            :aria-label="`Digit ${i + 1}`"
            :aria-invalid="invalid || undefined"
            :class="
                cn(
                    'size-12 rounded-xl border border-input bg-card text-center font-mono text-xl font-bold shadow-xs outline-none transition-all sm:size-14 sm:text-2xl',
                    'focus:-translate-y-0.5 focus:border-primary focus:ring-4 focus:ring-primary/15',
                    d && 'border-foreground/30',
                    invalid && 'border-danger focus:ring-danger/15',
                )
            "
            @focus="$event.target.select()"
            @input="onInput($event, i)"
            @keydown="onKeydown($event, i)"
            @paste="onPaste"
        />
    </div>
</template>
