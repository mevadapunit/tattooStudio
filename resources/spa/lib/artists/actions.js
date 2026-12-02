import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';

/**
 * Artist actions shared by the artists list and detail (tattoome-next artists-list / artist-detail).
 * Each resolves to the API result, or null when cancelled or failed (the error is toasted).
 */
async function run(fn) {
    try {
        return await fn();
    } catch (e) {
        toast.error(e?.message ?? 'Something went wrong. Please try again.');
        return null;
    }
}

/** Hold / release. `detail` uses the detail page's wording. */
export async function toggleHold(a, { detail = false } = {}) {
    const ok = await confirmAction(
        a.accountHold
            ? { title: `Release the hold on ${a.name}?`, description: detail ? 'They can sign in and use their account again.' : 'They can sign in again.', confirmLabel: 'Release hold', tone: 'primary' }
            : detail
              ? { title: `Put ${a.name} on hold?`, description: "They're blocked from signing in until you release the hold. Nothing is deleted.", confirmLabel: 'Hold account', tone: 'danger' }
              : { title: `Put ${a.name} on hold?`, description: "They can't sign in until you release the hold.", confirmLabel: 'Put on hold', tone: 'danger' },
    );
    if (!ok) return null;
    const res = await run(() => api.post(`/artists/${a.id}/hold`));
    if (res) toast.success(res.message);
    return res;
}

/** "Login as artist": audited server side; the shell banner's "Back to my account" switches back. */
export async function signInAsArtist(a, { detail = false } = {}) {
    const ok = await confirmAction({
        title: `Log in as ${a.name}?`,
        description: detail ? "You'll use the app as this artist until you switch back from the banner at the top." : "You'll be signed in to their studio as them until you switch back.",
        confirmLabel: 'Log in as artist',
        tone: 'primary',
    });
    if (!ok) return null;
    const res = await run(() => api.post(`/artists/${a.id}/impersonate`));
    if (res?.redirect) window.location.assign(res.redirect);
    return res;
}

export async function deleteArtist(a) {
    const ok = await confirmAction({
        title: `Delete ${a.name}?`,
        description: 'They will be signed out and can no longer log in. Their artworks, banners and subscription records are removed with the account.',
        confirmLabel: 'Delete artist',
        tone: 'danger',
    });
    if (!ok) return null;
    const res = await run(() => api.delete(`/artists/${a.id}`));
    if (res) toast.success(res.message ?? 'Artist deleted.');
    return res;
}

export async function sendArtistInvite(a) {
    const ok = await confirmAction({ title: `Send ${a.name} a set-password link?`, description: `${a.email} gets an email with a link to set their password.`, confirmLabel: 'Send link', tone: 'primary' });
    if (!ok) return null;
    const res = await run(() => api.post(`/artists/${a.id}/invite`));
    if (res) toast.success(res.message);
    return res;
}
