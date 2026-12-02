<script setup>
import { ref } from 'vue';
import { Eye, EyeOff } from 'lucide-vue-next';
import Input from './Input.vue';

const model = defineModel({ type: String, default: '' });
const visible = ref(false);
const input = ref(null);
defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <Input ref="input" v-model="model" :type="visible ? 'text' : 'password'">
        <template v-if="$slots.leading" #leading><slot name="leading" /></template>
        <template #trailing>
            <button
                type="button"
                class="grid size-7 place-items-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                :aria-label="visible ? 'Hide password' : 'Show password'"
                :aria-pressed="visible"
                @click="visible = !visible"
            >
                <EyeOff v-if="visible" class="size-4" />
                <Eye v-else class="size-4" />
            </button>
        </template>
    </Input>
</template>
