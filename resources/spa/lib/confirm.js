import { reactive } from 'vue';

/** State for the one <ConfirmHost> mounted in App.vue. */
export const confirmState = reactive({ open: false, options: null, resolve: null });

/**
 * Ask before doing something:
 *   if (!(await confirmAction({ title: 'Delete this walk-in?', tone: 'danger', confirmLabel: 'Delete' }))) return;
 * Resolves true when confirmed, false when cancelled or closed.
 */
export function confirmAction(options) {
    return new Promise((resolve) => {
        // Next tick: let an open menu finish closing first (focus handling would fight the dialog).
        setTimeout(() => Object.assign(confirmState, { open: true, options, resolve }), 0);
    });
}

export function finishConfirm(ok) {
    confirmState.resolve?.(ok);
    Object.assign(confirmState, { open: false, resolve: null });
}
