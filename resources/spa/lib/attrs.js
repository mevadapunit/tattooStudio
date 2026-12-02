import { computed, useAttrs } from 'vue';
import { cn } from './utils';

/**
 * For components with `inheritAttrs: false`: the caller's class merged over the base classes with
 * tailwind-merge (so `<Skeleton class="h-7 w-24">` replaces the default h-4 w-full), plus the
 * remaining attributes to bind on the root element.
 */
export function useMergedAttrs(base) {
    const attrs = useAttrs();
    const cls = computed(() => cn(typeof base === 'function' ? base() : base, attrs.class));
    const rest = computed(() => {
        const { class: _c, ...others } = attrs;
        return others;
    });
    return { cls, rest };
}
