import { api, isApiError } from '@/lib/api';

// Shared bits of the public website forms (contact, advertise, convention): tattoome-next lib/captcha.ts and
// components/site/forms/schemas.ts.

export const US_STATE_NAMES = [
    'Alabama', 'Alaska', 'Arizona', 'Arkansas', 'California', 'Colorado', 'Connecticut', 'Delaware', 'District of Columbia', 'Florida', 'Georgia',
    'Hawaii', 'Idaho', 'Illinois', 'Indiana', 'Iowa', 'Kansas', 'Kentucky', 'Louisiana', 'Maine', 'Maryland', 'Massachusetts', 'Michigan',
    'Minnesota', 'Mississippi', 'Missouri', 'Montana', 'Nebraska', 'Nevada', 'New Hampshire', 'New Jersey', 'New Mexico', 'New York',
    'North Carolina', 'North Dakota', 'Ohio', 'Oklahoma', 'Oregon', 'Pennsylvania', 'Rhode Island', 'South Carolina', 'South Dakota',
    'Tennessee', 'Texas', 'Utah', 'Vermont', 'Virginia', 'Washington', 'West Virginia', 'Wisconsin', 'Wyoming',
];

export const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
export const isEmail = (v) => EMAIL.test(String(v ?? '').trim());
export const isHttpUrl = (v) => {
    const s = String(v ?? '').trim();
    if (!/^https?:\/\//i.test(s)) return false;
    try {
        new URL(s);
        return true;
    } catch {
        return false;
    }
};
export const phoneDigits = (v) => String(v ?? '').replace(/\D/g, '').replace(/^1(?=\d{10}$)/, '');
export const validPhone = (v) => /^[2-9]\d{9}$/.test(phoneDigits(v));
export const PHONE_INVALID = "This isn't a valid phone number for United States. Check the area code and digits.";

/** Browser-side captcha rule (the API checks it again). Returns an error message or null. */
export function captchaError(v) {
    if (!v.captchaId) return 'Please wait for the security question to load';
    if (!/^\d{1,2}$/.test(v.captchaAnswer ?? '')) return 'Please answer the security question';
    return null;
}

/**
 * Check the answer before the "Are you sure?" step, so a wrong one is reported at once. Returns false (and
 * puts the server's message on `captchaAnswer`) when wrong; the caller then loads a new question.
 */
export async function precheckCaptcha(form) {
    try {
        await api.post('/public/captcha/check', { captchaId: form.values.captchaId, captchaAnswer: form.values.captchaAnswer });
        return true;
    } catch (e) {
        form.errors.captchaAnswer = isApiError(e) ? e.fields?.captchaAnswer ?? e.fields?.captchaId ?? e.message : "Couldn't check the answer. Please try again.";
        return false;
    }
}

/** Multipart body: every value as a field (booleans as 1/0, empty values left out) plus the files. */
export function multipart(values, files = {}) {
    const fd = new FormData();
    for (const [k, v] of Object.entries(values)) {
        if (v === null || v === undefined || v === '') continue;
        fd.append(k, typeof v === 'boolean' ? (v ? '1' : '0') : String(v));
    }
    for (const [k, f] of Object.entries(files)) if (f) fd.append(k, f);
    return fd;
}
