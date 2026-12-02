/** Same conversion the API does (TutorialController::convertToEmbedLink), for the live preview in the form. */
export function toEmbedUrl(link) {
    const url = String(link ?? '').trim();
    if (!/^https?:\/\/\S+$/i.test(url)) return null;
    const yt = url.match(/youtu\.be\/([\w-]{6,})/i) ?? url.match(/youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|v\/)([\w-]{6,})/i);
    if (yt) return `https://www.youtube.com/embed/${yt[1]}`;
    const vimeo = url.match(/vimeo\.com\/(?:video\/)?(\d+)/i);
    if (vimeo) return `https://player.vimeo.com/video/${vimeo[1]}`;
    return url;
}

/** Seconds → "m:ss" (the format the Blade getID3 helper stores). */
export function formatDuration(total) {
    const s = Math.max(0, Math.floor(total));
    return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
}

/** Duration of a picked video file, read from its metadata in the browser (null when unknown). */
export function readDuration(file) {
    return new Promise((resolve) => {
        const url = URL.createObjectURL(file);
        const v = document.createElement('video');
        v.preload = 'metadata';
        v.muted = true;
        let settled = false;
        const done = (val) => {
            if (settled) return;
            settled = true;
            URL.revokeObjectURL(url);
            resolve(val);
        };
        v.onloadedmetadata = () => done(Number.isFinite(v.duration) && v.duration > 0 ? formatDuration(v.duration) : null);
        v.onerror = () => done(null);
        setTimeout(() => done(null), 8000);
        v.src = url;
    });
}

export function progressHeadline(p) {
    if (!p) return '';
    if (p.total > 0 && p.watched >= p.total) return "You're all done — great work!";
    if (p.watched === 0) return "Let's begin your learning journey";
    const left = p.total - p.watched;
    return `You're doing great — ${left} tutorial${left === 1 ? '' : 's'} to go`;
}

export async function copyText(text) {
    if (navigator.clipboard?.writeText) return navigator.clipboard.writeText(text);
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    const ok = document.execCommand('copy');
    document.body.removeChild(ta);
    if (!ok) throw new Error('copy failed');
}
