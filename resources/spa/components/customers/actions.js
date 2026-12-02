/** Customer row / detail actions shared by the admin list and detail pages (tattoome-next customers-list). */
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';

/** "Send password link" (can sign in) or "Resend invite" (never set a password). */
export async function inviteCustomer(c) {
    const ok = await confirmAction(
        c.emailVerified
            ? { title: `Send ${c.name} a password link?`, description: `${c.email} gets an email with a link to set a new password.`, confirmLabel: 'Send link' }
            : { title: `Resend the invite to ${c.name}?`, description: `${c.email} gets a new email with a link to set their password and sign in.`, confirmLabel: 'Send invite' },
    );
    if (!ok) return false;
    try {
        const r = await api.post(`/admin/customers/${c.id}/invite`);
        toast.success(r.message);
        return true;
    } catch (e) {
        toast.error(e.message);
        return false;
    }
}

/** Delete confirm (tattoome-next DeleteCustomerDialog). Resolves true once deleted. */
export async function deleteCustomer(c) {
    const ok = await confirmAction({
        title: `Delete ${c.name ?? 'customer'}?`,
        description: "They'll be signed out and can no longer log in. Their appointments, forms and payments stay in the artists' records.",
        confirmLabel: 'Delete customer',
        tone: 'danger',
    });
    if (!ok) return false;
    try {
        const r = await api.delete(`/admin/customers/${c.id}`);
        toast.success(r.message);
        return true;
    } catch (e) {
        toast.error(e.message);
        return false;
    }
}
