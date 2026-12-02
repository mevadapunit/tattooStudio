import { onBeforeUnmount, ref, toValue, watch } from 'vue';

/** Seconds left until `until` (ms epoch, ref or getter), ticking every second. */
export function useCountdown(until) {
    const left = ref(0);
    let t = null;
    const calc = () => {
        const u = toValue(until);
        return u ? Math.max(0, Math.ceil((u - Date.now()) / 1000)) : 0;
    };
    watch(
        () => toValue(until),
        () => {
            clearInterval(t);
            left.value = calc();
            if (!left.value) return;
            t = setInterval(() => {
                left.value = calc();
                if (left.value <= 0) clearInterval(t);
            }, 1000);
        },
        { immediate: true },
    );
    onBeforeUnmount(() => clearInterval(t));
    return left;
}

/** 75 → "1:15" */
export const mmss = (s) => `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
