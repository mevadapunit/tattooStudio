<script setup>
import { ref } from 'vue';

/** Every setting of a block as JSON, for details the form doesn't cover. */
const props = defineProps({ value: { type: [Object, Array], default: null } });
const emit = defineEmits(['change']);
const text = ref(JSON.stringify(props.value, null, 2));
const err = ref(null);
function onInput(e) {
    text.value = e.target.value;
    try {
        emit('change', JSON.parse(text.value));
        err.value = null;
    } catch (x) {
        err.value = x.message;
    }
}
</script>

<template>
    <div class="space-y-1.5">
        <textarea
            :value="text"
            spellcheck="false"
            rows="12"
            maxlength="500000"
            class="w-full rounded-lg border border-input bg-card px-3 py-2 font-mono text-[11px] leading-snug shadow-xs outline-none focus:border-primary focus:ring-[3px] focus:ring-primary/15"
            @input="onInput"
        />
        <p v-if="err" class="text-[11px] text-danger">{{ err }}</p>
        <p v-else class="text-[11px] text-muted-foreground">Changes apply as you type when the JSON is valid.</p>
    </div>
</template>
