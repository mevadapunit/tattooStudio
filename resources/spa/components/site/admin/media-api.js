import { api } from '@/lib/api';
import { toast } from '@/lib/toast';

/** Uploads one file to Admin › Site pages › media; shows the error as a toast and rethrows. */
export async function uploadSiteMedia(file, onProgress) {
    try {
        return await api.upload('/site/admin/media', { file }, onProgress);
    } catch (e) {
        toast.error(e.message);
        throw e;
    }
}
export const isVideo = (url) => /\.(mp4|webm|mov)(\?|$)/i.test(url ?? '');
