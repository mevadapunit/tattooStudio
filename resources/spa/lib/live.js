import { onBeforeUnmount } from 'vue';

/**
 * Live updates (tattoome-next shell/live-updates.tsx). The shell's <LiveUpdates> polls the
 * notifications summary; when something new arrives it calls every registered reload, unless the
 * user is typing or has a form open in a dialog (a reload could reset what they entered).
 *
 * In a page:  useLiveReload(load)   // load() runs again when data changed for this user
 */
const listeners = new Set();

export function onLiveChange(fn) {
    listeners.add(fn);
    return () => listeners.delete(fn);
}

/** Register inside a component's setup; removed automatically on unmount. */
export function useLiveReload(fn) {
    const off = onLiveChange(fn);
    onBeforeUnmount(off);
    return off;
}

function busy() {
    const el = document.activeElement;
    const typing = !!el && (el.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName));
    return typing || !!document.querySelector('[role="dialog"][data-state="open"] form, [role="alertdialog"][data-state="open"]');
}

let pending = null;
export function emitLiveChange() {
    clearTimeout(pending);
    pending = setTimeout(function run() {
        if (busy()) {
            pending = setTimeout(run, 2000);
            return;
        }
        listeners.forEach((fn) => {
            try {
                fn();
            } catch {}
        });
    }, 300);
}
