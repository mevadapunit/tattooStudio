<script setup>
/**
 * Spam trap: hidden from people, filled in by bots (the API then pretends success). The input's name isn't one
 * browser autofill recognises, so a visitor's saved site never lands in it; v-model is sent as `website`.
 */
const model = defineModel({ type: String, default: '' });
</script>

<template>
    <div aria-hidden="true" class="absolute -left-[9999px] h-0 overflow-hidden">
        <label>
            Leave this field empty
            <input v-model="model" type="text" name="tm_hp_extra" tabindex="-1" autocomplete="off" data-1p-ignore data-lpignore="true" />
        </label>
    </div>
</template>
