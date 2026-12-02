import axios from 'axios';
import { TM } from './utils';

/**
 * JSON client for /spa-api. Same-origin session cookie; Laravel's XSRF-TOKEN cookie is sent back
 * as X-XSRF-TOKEN automatically by axios.
 *
 * Every failure becomes an ApiError with one shape:
 *   { status, code, message, fields: { name: "first message" }, meta }
 * Laravel validation (422 { message, errors }) and our own { error: { code, message, meta } } both map onto it.
 */
export class ApiError extends Error {
    constructor({ status = 0, code = 'NETWORK', message = 'Something went wrong. Please try again.', fields = {}, meta = {} }) {
        super(message);
        this.status = status;
        this.code = code;
        this.fields = fields;
        this.meta = meta;
    }
}

export const isApiError = (e) => e instanceof ApiError;

const http = axios.create({
    baseURL: TM.apiBase,
    withCredentials: true,
    withXSRFToken: true,
    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
});

function toApiError(err) {
    const res = err.response;
    if (!res) return new ApiError({ message: 'Can’t reach the server. Check your connection and try again.' });

    const body = res.data ?? {};
    if (body.error) {
        return new ApiError({ status: res.status, code: body.error.code, message: body.error.message, meta: body.error.meta ?? {} });
    }
    if (res.status === 422 && body.errors) {
        const fields = Object.fromEntries(Object.entries(body.errors).map(([k, v]) => [k, Array.isArray(v) ? v[0] : String(v)]));
        return new ApiError({ status: 422, code: 'VALIDATION', message: Object.values(fields)[0] ?? body.message, fields });
    }
    if (res.status === 419) {
        return new ApiError({ status: 419, code: 'SESSION_EXPIRED', message: 'Your session expired. Refresh the page and try again.' });
    }
    if (res.status === 429) {
        const retry = Number(res.headers['retry-after'] ?? 60);
        return new ApiError({
            status: 429,
            code: 'RATE_LIMITED',
            message: `Too many attempts. Try again in ${retry} seconds.`,
            meta: { retryAfter: retry },
        });
    }
    return new ApiError({ status: res.status, code: `HTTP_${res.status}`, message: body.message || undefined });
}

/** Errors every page handles the same way: signed out, or the Blade app needs a step first. */
const handlers = { unauthenticated: null };
export const onUnauthenticated = (fn) => (handlers.unauthenticated = fn);

async function request(config) {
    try {
        const res = await http.request(config);
        return res.data;
    } catch (err) {
        const e = toApiError(err);
        if (e.code === 'REDIRECT' && e.meta.redirect) {
            // Artist must finish a step first (agreement, plan, account hold). Don't reload the page
            // they are already on (e.g. the bell polling while they fix their plan).
            const target = new URL(e.meta.redirect, window.location.origin);
            if (target.pathname !== window.location.pathname) window.location.assign(target.href);
        } else if (e.status === 401 && handlers.unauthenticated) {
            handlers.unauthenticated();
        }
        throw e;
    }
}

export const api = {
    get: (url, params) => request({ method: 'get', url, params }),
    post: (url, data) => request({ method: 'post', url, data }),
    put: (url, data) => request({ method: 'put', url, data }),
    patch: (url, data) => request({ method: 'patch', url, data }),
    delete: (url, data) => request({ method: 'delete', url, data }),
    /**
     * multipart/form-data (files). `data` is a FormData or a plain object (arrays → key[]).
     * Laravel can't read multipart PUT, so send updates as POST.
     */
    upload: (url, data, onProgress) =>
        request({
            method: 'post',
            url,
            data: data instanceof FormData ? data : toFormData(data),
            onUploadProgress: onProgress ? (e) => onProgress(e.total ? Math.round((e.loaded / e.total) * 100) : 0) : undefined,
        }),
    /** URL for downloads (exports, PDFs) to open with window.location / <a href>. */
    url: (path, params) => {
        const qs = params ? new URLSearchParams(Object.entries(params).filter(([, v]) => v !== '' && v != null)).toString() : '';
        return `${TM.apiBase}${path}${qs ? `?${qs}` : ''}`;
    },
};

export function toFormData(obj) {
    const fd = new FormData();
    for (const [k, v] of Object.entries(obj ?? {})) {
        if (v === undefined || v === null) continue;
        if (Array.isArray(v)) v.forEach((x) => fd.append(`${k}[]`, x));
        else if (typeof v === 'boolean') fd.append(k, v ? '1' : '0');
        else fd.append(k, v);
    }
    return fd;
}
