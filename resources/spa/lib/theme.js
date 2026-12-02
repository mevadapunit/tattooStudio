import { computed, ref } from 'vue';

const KEY = 'tm:theme';
const media = window.matchMedia('(prefers-color-scheme: dark)');

/** 'light' | 'dark' | 'system' (spa.blade.php applies it before first paint). */
const theme = ref(localStorage.getItem(KEY) || 'system');
const systemDark = ref(media.matches);
media.addEventListener('change', (e) => {
    systemDark.value = e.matches;
    apply();
});

const resolved = computed(() => (theme.value === 'system' ? (systemDark.value ? 'dark' : 'light') : theme.value));

function apply() {
    const root = document.documentElement;
    // No colour transitions while the whole page flips theme.
    root.classList.add('[&_*]:!transition-none');
    root.classList.toggle('dark', resolved.value === 'dark');
    requestAnimationFrame(() => root.classList.remove('[&_*]:!transition-none'));
}

function setTheme(value) {
    theme.value = value;
    try {
        localStorage.setItem(KEY, value);
    } catch {}
    apply();
}

export function useTheme() {
    return { theme, resolved, setTheme };
}
