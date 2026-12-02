<script setup>
import { computed, ref } from 'vue';
import { ChevronDown } from 'lucide-vue-next';
import { formatPhone } from '@/lib/customer/constants';
import { cn } from '@/lib/utils';

/**
 * Phone number with a country picker, in the tattoome-next PhoneInput look. TattooMe accounts use
 * North American numbers (+1), so the picker offers the +1 countries; v-model is the formatted number.
 */
defineOptions({ inheritAttrs: false });
const model = defineModel({ type: String, default: '' });
defineProps({ invalid: Boolean, placeholder: { type: String, default: '(555) 123-4567' } });
const COUNTRIES = [
    { code: 'US', name: 'United States', flag: '🇺🇸' },
    { code: 'CA', name: 'Canada', flag: '🇨🇦' },
];
const country = ref('US');
const flag = computed(() => COUNTRIES.find((c) => c.code === country.value)?.flag);
function onInput(e) {
    model.value = formatPhone(e.target.value);
    e.target.value = model.value;
}
function onKey(e) {
    if (e.key.length === 1 && !/\d/.test(e.key) && !e.ctrlKey && !e.metaKey && !e.altKey) e.preventDefault();
}
</script>

<template>
    <div
        :class="
            cn(
                'flex w-full items-stretch rounded-lg border border-input bg-card shadow-xs transition-[border-color,box-shadow] focus-within:border-primary focus-within:ring-[3px] focus-within:ring-primary/15 hover:border-foreground/25',
                invalid && 'border-danger focus-within:border-danger focus-within:ring-danger/15',
            )
        "
    >
        <label class="relative flex shrink-0 cursor-pointer items-center gap-1 rounded-l-lg border-r border-input px-2.5 text-sm transition-colors hover:bg-muted focus-within:bg-muted">
            <span class="text-base leading-none">{{ flag }}</span>
            <span class="tabular text-muted-foreground">+1</span>
            <ChevronDown class="size-3.5 text-muted-foreground" />
            <select v-model="country" class="absolute inset-0 cursor-pointer opacity-0" aria-label="Country">
                <option v-for="c in COUNTRIES" :key="c.code" :value="c.code">{{ c.flag }} {{ c.name }} (+1)</option>
            </select>
        </label>
        <input
            v-bind="$attrs"
            :value="model"
            type="tel"
            inputmode="numeric"
            autocomplete="tel-national"
            :placeholder="placeholder"
            :aria-invalid="invalid || undefined"
            class="h-10 min-w-0 flex-1 bg-transparent px-3 text-base outline-none placeholder:text-muted-foreground/70 sm:h-9 sm:text-sm"
            @input="onInput"
            @keydown="onKey"
        />
    </div>
</template>
