import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';

/** Approve (with the "approved" email to the submitter). Resolves the updated convention, or null. */
export async function approveConvention(c) {
    const ok = await confirmAction({
        title: `Approve ${c.eventName}?`,
        description: 'It will show on the public conventions page and the submitter gets an approval email.',
        confirmLabel: 'Approve and email',
    });
    if (!ok) return null;
    const id = toast.loading('Approving and sending the email…');
    try {
        const res = await api.post(`/content/conventions/${c.id}/approve`);
        toast.success(res.message, { id });
        return res.convention;
    } catch (e) {
        toast.error(e.message, { id });
        return null;
    }
}
