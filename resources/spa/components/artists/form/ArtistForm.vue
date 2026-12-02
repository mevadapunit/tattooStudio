<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import {
    AlertCircle, BadgeCheck, CalendarClock, CheckCircle2, Clapperboard, CreditCard, FileBadge, Gift, Lock, MapPin, Palette, Share2, Sparkles, Store, Trash2, UserRound,
} from 'lucide-vue-next';
import { format } from 'date-fns';
import { api, isApiError } from '@/lib/api';
import { auth } from '@/lib/auth';
import { confirmAction } from '@/lib/confirm';
import { fmtDate } from '@/lib/format';
import { toast } from '@/lib/toast';
import { cn } from '@/lib/utils';
import {
    CC_FEE_OPTIONS, DAYS, DEFAULT_BUSINESS_HOURS, FORM_AMENITIES, LANGUAGES, PAYMENT_METHODS, PAYMENT_METHOD_LABEL, UNIQUE_OFFERINGS, US_STATES, WONT_DO, formatPhone,
} from '@/lib/artists/options';
import { attachPlaces } from '@/lib/artists/places';
import { availabilityError, useAvailability } from '@/lib/artists/form';
import { useRequest } from '@/composables/useRequest';
import PageHeader from '@/components/data/PageHeader.vue';
import PhoneInput from '@/components/auth/PhoneInput.vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import DatePicker from '@/components/ui/DatePicker.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Field from '@/components/ui/Field.vue';
import FileDrop from '@/components/ui/FileDrop.vue';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PasswordStrength from '@/components/ui/PasswordStrength.vue';
import Select from '@/components/ui/Select.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Spinner from '@/components/ui/Spinner.vue';
import Textarea from '@/components/ui/Textarea.vue';
import ChipGroup from '@/components/artists/ChipGroup.vue';
import FormSection from '@/components/artists/FormSection.vue';
import HoursEditor from '@/components/artists/HoursEditor.vue';
import ToggleTile from '@/components/artists/ToggleTile.vue';
import AvailabilityIcon from './AvailabilityIcon.vue';
import DocBlock from './DocBlock.vue';
import ProfileHeader from './ProfileHeader.vue';
import ShareLinks from './ShareLinks.vue';
import StudioAdminCard from './StudioAdminCard.vue';
import TourLinkPreview from './TourLinkPreview.vue';

/**
 * Artist profile form (tattoome-next components/people/artist-form) shared by Admin › Create / Edit
 * artist, Sales › My artists and Artist › Shop profile (mode "self"). Long form → sticky section nav
 * (desktop) / step pills (mobile), dirty-state guard, files queued and uploaded with progress after
 * the profile saves.
 */
const props = defineProps({
    mode: { type: String, required: true }, // create | edit | self
    artistId: { type: [String, Number], default: null },
    base: { type: String, default: '/admin/artists' },
});
const router = useRouter();
const route = useRoute();
const self = props.mode === 'self';
const creating = props.mode === 'create';
const editing = !creating;

const SECTIONS = [
    { id: 'account', label: 'Artist info', icon: UserRound, fields: ['name', 'username', 'email', 'password', 'phone', 'yearsInTrade'] },
    { id: 'address', label: 'Address', icon: MapPin, fields: ['address', 'address2', 'country', 'state', 'city', 'zipcode'] },
    { id: 'shop', label: 'Shop', icon: Store, fields: ['hourlyRate', 'shopPercentage', 'ccFees', 'ccFeesPercentage', 'shopName', 'shopEmail', 'shopWebsite'] },
    { id: 'payment', label: 'Payment info', icon: CreditCard, fields: ['depositAmount', 'zelleEmail', 'zellePhone', 'paypalName', 'paymentMethods'] },
    { id: 'styles', label: 'Styles & services', icon: Palette, fields: ['specialties', 'amenities', 'languages', 'wontDo', 'uniqueOfferings'] },
    { id: 'social', label: 'Social & media', icon: Share2, fields: ['instaHandle', 'facebookHandle', 'youtubeHandle', 'twitterHandle', 'googleMapUrl', 'yelpUrl', 'introVideoType', 'introVideoLink', 'matterportVirtualTour'] },
    { id: 'licenses', label: 'Licenses', icon: FileBadge, fields: ['bbpExpiration', 'licenseExpiration'] },
    { id: 'hours', label: 'Business hours', icon: CalendarClock, fields: ['hours'] },
];
const sectionOf = (field) => SECTIONS.find((s) => s.fields.includes(String(field).split('.')[0]))?.id ?? null;

// ── API paths ─────────────────────────────────────────────────────
const apiBase = self ? '/artist-account/profile' : '/artists';
const optionsPath = self ? '/artist-account/profile/options' : '/artists/form/options';
const filesBase = (id) => (self ? '/artist-account/profile/files' : `/artists/${id}/files`);
const studioPath = (id) => (self ? '/artist-account/profile/studio-password' : `/artists/${id}/studio-password`);
const extractPath = self ? '/artist-account/profile/extract-date' : '/artists/extract-date';

const requestId = computed(() => (creating && /^\d+$/.test(String(route.query.request ?? '')) ? Number(route.query.request) : null));
const opts = useRequest(() => api.get(optionsPath, requestId.value ? { request: requestId.value } : undefined));
const detail = useRequest(() => (creating ? Promise.resolve(null) : api.get(self ? apiBase : `/artists/${props.artistId}/form`)), { deps: () => props.artistId });
const dto = computed(() => detail.data.value);
const request = computed(() => opts.data.value?.request ?? null);
const styles = computed(() => opts.data.value?.styles ?? []);
const ai = computed(() => Boolean(opts.data.value?.aiDateExtraction));
const ready = computed(() => Boolean(opts.data.value) && (creating || Boolean(dto.value)));
const loadError = computed(() => detail.error.value || (!opts.data.value && opts.error.value));
const notFound = computed(() => isApiError(loadError.value) && loadError.value.status === 404);

const back = self ? null : props.mode === 'edit' ? { to: `${props.base}/${props.artistId}`, label: 'Back to artist' } : { to: props.base, label: 'Artists' };

// ── Values ────────────────────────────────────────────────────────
/** Deep copy that also works on reactive proxies (structuredClone throws on them). */
const clone = (v) => JSON.parse(JSON.stringify(v));
const s = (v) => (v === null || v === undefined ? '' : String(v));
function blankValues() {
    return {
        name: '', username: '', email: '', password: '', requestId: null,
        phone: '', yearsInTrade: '1',
        address: '', address2: '', country: 'USA', state: '', city: '', zipcode: '', latitude: null, longitude: null,
        hourlyRate: '100', shopPercentage: '40', ccFees: '2', ccFeesPercentage: '3', shopName: '', shopEmail: '', shopWebsite: '',
        depositAmount: '50', zelleEmail: '', zellePhone: '', paypalName: '', paymentMethods: ['Cash'],
        specialties: [], amenities: Object.fromEntries(FORM_AMENITIES.map((a) => [a.key, a.default])), languages: ['English'], wontDo: [], uniqueOfferings: [],
        instaHandle: '', facebookHandle: '', youtubeHandle: '', twitterHandle: '', googleMapUrl: '', yelpUrl: '',
        introVideoType: null, introVideoLink: '', matterportVirtualTour: '',
        bbpExpiration: '', licenseExpiration: '',
        hours: structuredClone(DEFAULT_BUSINESS_HOURS),
    };
}
function initialValues() {
    const v = blankValues();
    if (dto.value) {
        const p = dto.value.profile;
        Object.assign(v, {
            ...p,
            name: dto.value.name,
            username: dto.value.username,
            email: dto.value.email,
            phone: formatPhone(p.phone),
            zellePhone: formatPhone(p.zellePhone),
            yearsInTrade: s(p.yearsInTrade),
            hourlyRate: s(p.hourlyRate),
            shopPercentage: s(p.shopPercentage),
            ccFeesPercentage: s(p.ccFeesPercentage),
            depositAmount: s(p.depositAmount),
            hours: clone(p.hours),
            amenities: { ...p.amenities },
        });
        return v;
    }
    const traditional = styles.value.find((st) => st.title.toLowerCase() === 'traditional');
    if (traditional) v.specialties = [traditional.id];
    if (request.value) {
        Object.assign(v, {
            name: request.value.name, username: request.value.username, email: request.value.email, phone: formatPhone(request.value.phone),
            instaHandle: request.value.instagram ?? '', address: request.value.shopAddress ?? '', requestId: request.value.id,
        });
    }
    return v;
}
const values = reactive(blankValues());
const errors = reactive({});
const snapshot = ref('');
const err = (k) => errors[k] ?? null;
const clearErrors = () => Object.keys(errors).forEach((k) => delete errors[k]);
function resetTo(v) {
    Object.assign(values, clone(v));
    snapshot.value = JSON.stringify(values);
}
watch(ready, (ok) => {
    if (!ok) return;
    resetTo(initialValues());
    nextTick(() => {
        bindPlaces();
        startSpy();
    });
}, { immediate: true });

// ── Files queued until save ───────────────────────────────────────
const FILE_LABEL = { avatar: 'Profile photo', license: 'Tattoo license', bbp: 'BBP certificate', zelleQr: 'Zelle QR code', introVideo: 'Intro video' };
const pending = reactive({});
const removed = reactive({});
const progress = reactive({});
const existing = (k) => (removed[k] ? null : dto.value?.files?.[k] ?? null);
const pick = (k, file) => {
    if (file) pending[k] = file;
    else delete pending[k];
};
const removeExisting = (k) => (removed[k] = true);
function undoFile(k) {
    if (pending[k]) return pick(k, null);
    delete removed[k];
}
const avatarSlot = computed(() => ({ savedUrl: dto.value?.files?.avatar?.url ?? null, file: pending.avatar, removed: Boolean(removed.avatar), progress: progress.avatar ?? null }));
const dirty = computed(() => Boolean(snapshot.value) && (JSON.stringify(values) !== snapshot.value || Object.keys(pending).length > 0 || Object.keys(removed).length > 0));
const phase = ref(null);
const saving = computed(() => phase.value !== null);

function beforeUnload(e) {
    if (!dirty.value || saving.value) return;
    e.preventDefault();
    e.returnValue = '';
}
onMounted(() => window.addEventListener('beforeunload', beforeUnload));
onBeforeUnmount(() => window.removeEventListener('beforeunload', beforeUnload));

// ── Address autocomplete (Google Places) ───────────────────────────
const addressWrap = ref(null);
async function bindPlaces() {
    const input = addressWrap.value?.querySelector('input');
    await attachPlaces(input, opts.data.value?.mapsKey, (pl) => {
        const stateName = US_STATES.find(([code]) => code === pl.state)?.[1];
        if (pl.street) values.address = pl.street;
        if (pl.city) values.city = pl.city;
        if (stateName) values.state = stateName;
        if (pl.zipcode) values.zipcode = pl.zipcode;
        values.country = !pl.country || pl.country === 'United States' ? 'USA' : pl.country;
        values.latitude = pl.latitude ? Number(pl.latitude) : null;
        values.longitude = pl.longitude ? Number(pl.longitude) : null;
    }, { country: 'us' });
}
const stateOptions = computed(() => {
    const init = snapshot.value ? JSON.parse(snapshot.value).state : '';
    return [
        ...(init && !US_STATES.some(([, n]) => n === init) ? [{ value: init, label: init }] : []),
        ...US_STATES.map(([, name]) => ({ value: name, label: name })),
    ];
});

// ── Live availability + referral lookup (create only) ──────────────
const userAvail = useAvailability('username', () => values.username, { enabled: () => creating });
const emailAvail = useAvailability('email', () => values.email, { enabled: () => creating });
const referral = ref(null);
let referralTimer = null;
let appliedReferral = null;
watch(() => values.email, (email) => {
    if (!creating) return;
    clearTimeout(referralTimer);
    const e = String(email ?? '').trim().toLowerCase();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e)) return (referral.value = null);
    referralTimer = setTimeout(async () => {
        try {
            const r = await api.get('/artists/referral-lookup', { email: e });
            if (String(values.email).trim().toLowerCase() !== e) return;
            referral.value = r.found ? r.referral : null;
            if (r.found && appliedReferral !== r.referral.id) {
                appliedReferral = r.referral.id;
                if (!values.name) values.name = r.referral.name;
                if (!values.phone && r.referral.phone) values.phone = formatPhone(r.referral.phone);
                if (!values.instaHandle && r.referral.instagram) values.instaHandle = r.referral.instagram;
            }
        } catch {
            /* a convenience only */
        }
    }, 500);
});
onBeforeUnmount(() => clearTimeout(referralTimer));

// ── AI date reading ───────────────────────────────────────────────
const aiState = reactive({ bbp: null, license: null });
async function readDate(kind, file) {
    if (!ai.value) return (aiState[kind] = { status: 'off' });
    aiState[kind] = { status: 'reading' };
    try {
        const fd = new FormData();
        fd.append('kind', kind);
        fd.append('file', file);
        const r = await api.upload(extractPath, fd);
        if (pending[kind] !== file) return;
        if (kind === 'bbp') values.bbpExpiration = r.value;
        else values.licenseExpiration = r.value;
        delete errors[kind === 'bbp' ? 'bbpExpiration' : 'licenseExpiration'];
        aiState[kind] = { status: 'ok', text: kind === 'bbp' ? fmtDate(`${r.value}T12:00:00`) : format(new Date(`${r.value}-15T12:00:00`), 'MMMM yyyy') };
    } catch {
        aiState[kind] = { status: 'fail' };
    }
}
function pickDoc(kind, file) {
    pick(kind, file);
    if (file) readDate(kind, file);
    else aiState[kind] = null;
}

// ── Section nav / scroll spy ──────────────────────────────────────
const active = ref('account');
let spy = null;
function startSpy() {
    if (spy) return;
    spy = new IntersectionObserver((entries) => {
        const vis = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
        if (vis[0]) active.value = vis[0].target.id;
    }, { rootMargin: '-90px 0px -55% 0px', threshold: 0 });
    SECTIONS.forEach((sec) => {
        const el = document.getElementById(sec.id);
        if (el) spy.observe(el);
    });
}
onBeforeUnmount(() => spy?.disconnect());
const go = (id) => document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
const sectionErrors = computed(() => new Set(Object.keys(errors).map(sectionOf).filter(Boolean)));
const sectionIndex = computed(() => SECTIONS.findIndex((sec) => sec.id === active.value));
function jumpToFirstError(keys) {
    const first = SECTIONS.find((sec) => keys.some((k) => sectionOf(k) === sec.id));
    if (first) setTimeout(() => go(first.id), 50);
}

// ── Client validation (tattoome-next artistProfileSchema messages) ─
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const URL_RE = /^https?:\/\/\S+$/i;
function validate(v) {
    const e = {};
    const digits = (x) => String(x ?? '').replace(/\D/g, '');
    const phoneMsg = (x) => (digits(x).length < 10 ? 'This number is too short for United States (10 digits)' : digits(x).length > 10 ? 'This number is too long for United States (10 digits)' : null);
    const num = (x) => (String(x ?? '').trim() === '' ? NaN : Number(x));
    if (creating) {
        if (v.name.trim().length < 2) e.name = "Enter the artist's full name";
        if (v.username.trim().length < 3) e.username = 'At least 3 characters';
        else if (!/^[a-zA-Z0-9_.]+$/.test(v.username.trim())) e.username = 'Letters, numbers, dots and underscores only';
        if (!EMAIL.test(v.email.trim())) e.email = 'Enter a valid email address';
        if (v.password) {
            if (v.password.length < 8) e.password = 'At least 8 characters';
            else if (!/[a-z]/.test(v.password)) e.password = 'Add a lowercase letter';
            else if (!/[A-Z]/.test(v.password)) e.password = 'Add an uppercase letter';
            else if (!/\d/.test(v.password)) e.password = 'Add a number';
        }
    }
    if (!digits(v.phone)) e.phone = 'Enter a phone number';
    else if (phoneMsg(v.phone)) e.phone = phoneMsg(v.phone);
    const years = num(v.yearsInTrade);
    if (Number.isNaN(years)) e.yearsInTrade = 'Years in trade must be a number';
    else if (!Number.isInteger(years)) e.yearsInTrade = 'Whole years only';
    else if (years < 0) e.yearsInTrade = "Can't be negative";
    else if (years > 80) e.yearsInTrade = 'That seems too high';
    if (!v.address.trim()) e.address = 'Enter the street address';
    if (!v.country.trim()) e.country = 'Enter the country';
    if (!v.state.trim()) e.state = 'Choose a state';
    if (!v.city.trim()) e.city = 'Enter the city';
    if (!/^\d{5}(-\d{4})?$/.test(v.zipcode.trim())) e.zipcode = 'Enter a 5-digit ZIP code';
    const money = (k, label, max) => {
        const n = num(v[k]);
        if (Number.isNaN(n)) e[k] = `${label} must be a number`;
        else if (n < 0) e[k] = `${label} can't be negative`;
        else if (n > max) e[k] = `${label} is too large`;
    };
    const percent = (k, label) => {
        const n = num(v[k]);
        if (Number.isNaN(n)) e[k] = `${label} must be a number`;
        else if (n < 0 || n > 100) e[k] = `${label} must be between 0 and 100`;
    };
    money('hourlyRate', 'Hourly rate', 10000);
    percent('shopPercentage', 'Shop percentage');
    if (!['1', '2', '3'].includes(String(v.ccFees))) e.ccFees = 'Choose who pays credit card fees';
    percent('ccFeesPercentage', 'Card fee percentage');
    if (!v.shopName.trim()) e.shopName = 'Enter the shop name';
    if (!EMAIL.test(v.shopEmail.trim())) e.shopEmail = 'Enter a valid email address';
    for (const k of ['shopWebsite', 'googleMapUrl', 'yelpUrl']) if (v[k]?.trim() && !URL_RE.test(v[k].trim())) e[k] = 'Enter a full URL starting with https://';
    money('depositAmount', 'Default deposit', 100000);
    if (v.zelleEmail?.trim() && !EMAIL.test(v.zelleEmail.trim())) e.zelleEmail = 'Enter a valid email address';
    if (digits(v.zellePhone) && phoneMsg(v.zellePhone)) e.zellePhone = phoneMsg(v.zellePhone);
    if (!v.paymentMethods.length) e.paymentMethods = 'Select at least one payment option';
    if (!v.specialties.length) e.specialties = 'Choose at least one specialty';
    if (!v.languages.length) e.languages = 'Select at least one language';
    if (v.introVideoType === 'LINK' && !v.introVideoLink?.trim()) e.introVideoLink = 'Paste the video link or embed code';
    for (const d of DAYS) {
        const h = v.hours[d.key];
        if (!h.closed && !(h.from < h.to)) e[`hours.${d.key}.to`] = 'Closing time must be after opening time';
    }
    // Rules the schema can't see (they depend on files).
    if ((pending.bbp || existing('bbp')) && !v.bbpExpiration) e.bbpExpiration = 'BBP expiration date is required when a Bloodborne Pathogen Certification is uploaded.';
    if (v.introVideoType === 'UPLOAD' && !pending.introVideo && !existing('introVideo')) e.introVideoType = 'Choose a video file to upload, or switch to a link.';
    return e;
}
const submitted = ref(0);
watch(values, () => {
    if (!submitted.value) return;
    const e = validate(values);
    for (const k of Object.keys(errors)) if (!e[k] && !serverOnly.has(k)) delete errors[k];
    Object.assign(errors, e);
}, { deep: true });
const serverOnly = new Set();

function payload(v) {
    const out = {
        ...v,
        phone: v.phone, zellePhone: v.zellePhone || null,
        latitude: v.latitude === '' ? null : v.latitude, longitude: v.longitude === '' ? null : v.longitude,
        introVideoLink: v.introVideoType === 'LINK' ? v.introVideoLink : null,
    };
    if (!creating) ['name', 'username', 'email', 'password', 'requestId'].forEach((k) => delete out[k]);
    else if (!out.password) out.password = null;
    return out;
}

// ── Submit ────────────────────────────────────────────────────────
async function submit() {
    if (saving.value) return;
    submitted.value++;
    clearErrors();
    serverOnly.clear();
    const problems = validate(values);
    if (Object.keys(problems).length) {
        Object.assign(errors, problems);
        toast.error('Please fix the highlighted fields.');
        return jumpToFirstError(Object.keys(problems));
    }
    const v = clone(values);
    let id = dto.value?.id ?? 0;
    let message = 'Saved.';
    try {
        phase.value = 'Saving profile';
        if (creating) {
            const r = await api.post('/artists', payload(v));
            id = r.id;
            message = r.message;
        } else if (props.mode === 'edit') {
            message = (await api.put(`/artists/${id}`, payload(v))).message;
        } else {
            message = (await api.put(apiBase, payload(v))).message;
        }
    } catch (e) {
        phase.value = null;
        if (isApiError(e) && Object.keys(e.fields ?? {}).length) {
            for (const [k, msg] of Object.entries(e.fields)) {
                const key = k.replace(/\.\d+$/, '');
                errors[key] = Array.isArray(msg) ? msg[0] : msg;
                serverOnly.add(key);
            }
            toast.error(e.message || 'Please fix the highlighted fields.');
            jumpToFirstError(Object.keys(e.fields));
        } else {
            toast.error(isApiError(e) ? e.message : 'Something went wrong. Please try again.');
        }
        return;
    }

    // Files after the profile exists. Failures don't lose the profile save.
    const failed = [];
    for (const k of Object.keys(removed)) {
        if (pending[k]) continue;
        try {
            await api.delete(`${filesBase(id)}/${k}`);
        } catch {
            failed.push(FILE_LABEL[k]);
        }
    }
    for (const [k, file] of Object.entries(pending)) {
        if (k === 'introVideo' && v.introVideoType !== 'UPLOAD') continue;
        phase.value = `Uploading ${FILE_LABEL[k].toLowerCase()}`;
        const fd = new FormData();
        if (k === 'bbp' && v.bbpExpiration) fd.append('expiresOn', v.bbpExpiration);
        if (k === 'license' && v.licenseExpiration) fd.append('expiresOn', v.licenseExpiration);
        fd.append('file', file);
        try {
            await api.upload(`${filesBase(id)}/${k}`, fd, (p) => (progress[k] = p));
        } catch (e) {
            failed.push(`${FILE_LABEL[k]}${isApiError(e) ? ` (${e.message})` : ''}`);
        }
    }
    if (self) await detail.reload();
    Object.keys(progress).forEach((k) => delete progress[k]);
    Object.keys(pending).forEach((k) => delete pending[k]);
    Object.keys(removed).forEach((k) => delete removed[k]);
    phase.value = null;
    submitted.value = 0;

    if (failed.length) toast.warning(`Profile saved, but some files didn't upload: ${failed.join(', ')}`);
    else toast.success(message);

    if (self) snapshot.value = JSON.stringify(values);
    else {
        snapshot.value = JSON.stringify(values);
        router.push(`${props.base}/${id}`);
    }
}

async function cancel() {
    if (dirty.value && !(await confirmAction({ title: 'Discard your unsaved changes?', description: "Anything you've changed on this page since the last save is lost.", confirmLabel: 'Discard changes', tone: 'danger' }))) return;
    if (self) {
        resetTo(JSON.parse(snapshot.value));
        Object.keys(pending).forEach((k) => delete pending[k]);
        Object.keys(removed).forEach((k) => delete removed[k]);
        clearErrors();
        submitted.value = 0;
    } else {
        snapshot.value = JSON.stringify(values);
        Object.keys(pending).forEach((k) => delete pending[k]);
        Object.keys(removed).forEach((k) => delete removed[k]);
        router.push(back?.to ?? props.base);
    }
}

// ── Specialties ───────────────────────────────────────────────────
function specialtyOptions(i) {
    const cur = values.specialties[i];
    const used = new Set(values.specialties.filter((_, j) => j !== i));
    return [...(i > 0 && cur ? [{ value: '', label: '— None —' }] : []), ...styles.value.filter((st) => !used.has(st.id)).map((st) => ({ value: String(st.id), label: st.title }))];
}
function setSpecialty(i, v) {
    const next = [...values.specialties];
    if (v) next[i] = Number(v);
    else next.splice(i, 1);
    values.specialties = next.filter(Boolean);
}

const hoursErrors = computed(() => Object.fromEntries(DAYS.map((d) => [d.key, errors[`hours.${d.key}.to`] ?? errors[`hours.${d.key}.from`] ?? null])));
const title = computed(() => (creating ? (request.value ? `Onboard ${request.value.name}` : 'Create artist') : props.mode === 'edit' ? `Edit ${dto.value?.name ?? 'artist'}` : 'Artist Profile'));
const description = creating
    ? 'The artist gets a 2-month Limited plan and a welcome email with a link to set their password.'
    : props.mode === 'edit'
      ? "Name, username and email can't be changed."
      : 'This is what clients see on your TattooMe profile.';
const today = fmtDate(new Date());
const me = computed(() => opts.data.value?.me ?? { email: auth.user?.email, role: auth.user?.role });
const INTRO_TYPES = [[null, 'None'], ['UPLOAD', 'Upload'], ['LINK', 'Link / embed']];
const zelleQrCurrent = computed(() => (existing('zelleQr') && !existing('zelleQr').missing ? existing('zelleQr').url : null));
</script>

<template>
    <div v-if="loadError">
        <PageHeader :title="self ? 'Artist Profile' : 'Edit artist'" :back="back" />
        <div class="card">
            <EmptyState
                :icon="AlertCircle"
                :title="notFound ? 'Artist not found' : 'Couldn\'t load this profile'"
                :body="notFound ? 'They may have been deleted or aren\'t one of your artists.' : 'Please refresh to try again.'"
            />
        </div>
    </div>

    <div v-else-if="!ready" class="space-y-6">
        <div class="space-y-2">
            <Skeleton class="h-4 w-24" />
            <Skeleton class="h-8 w-56" />
            <Skeleton class="h-4 w-80" />
        </div>
        <div class="grid gap-6 lg:grid-cols-[220px_minmax(0,1fr)]">
            <div class="hidden space-y-2 lg:block">
                <Skeleton v-for="sec in SECTIONS" :key="sec.id" class="h-9 w-full rounded-lg" />
            </div>
            <div class="space-y-5">
                <div v-for="i in 3" :key="i" class="card space-y-4 p-5">
                    <Skeleton class="h-6 w-40" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Skeleton v-for="j in 4" :key="j" class="h-10" />
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form v-else method="post" novalidate @submit.prevent="submit">
        <PageHeader :title="title" :description="description" :back="back">
            <template v-if="dto" #meta><Badge :tone="dto.plan.tone">{{ dto.plan.label }}</Badge></template>
        </PageHeader>

        <Alert v-if="request" tone="info" :title="`Onboarding artist request #${request.id}`" class="mb-5">
            We prefilled the details from {{ request.name }}'s request. Complete the rest of the profile to create the account.
        </Alert>

        <ProfileHeader :name="values.name" :shop-name="values.shopName" :self="self" :avatar="avatarSlot" :disabled="saving" @pick="(k, f) => pick(k, f)" @remove="removeExisting" @undo="undoFile" />

        <ShareLinks v-if="dto?.username" :username="dto.username" :self="self" />

        <!-- Mobile stepper -->
        <div class="sticky top-14 z-30 -mx-4 mb-4 border-b bg-background/90 px-4 py-2 backdrop-blur-xl lg:hidden">
            <div class="mb-1.5 flex items-center justify-between text-xs text-muted-foreground">
                <span>Step {{ sectionIndex + 1 }} of {{ SECTIONS.length }}</span>
                <span class="font-medium text-foreground">{{ SECTIONS[sectionIndex]?.label }}</span>
            </div>
            <div class="mb-2 h-1 overflow-hidden rounded-full bg-muted">
                <div class="h-full rounded-full bg-primary transition-[width] duration-300" :style="{ width: `${((sectionIndex + 1) / SECTIONS.length) * 100}%` }" />
            </div>
            <div class="scrollbar-none -mx-1 flex gap-1.5 overflow-x-auto px-1">
                <button
                    v-for="(sec, i) in SECTIONS"
                    :key="sec.id"
                    type="button"
                    :class="cn('inline-flex h-7 shrink-0 items-center gap-1.5 rounded-full border px-2.5 text-xs font-medium transition-colors', active === sec.id ? 'border-primary bg-primary text-primary-foreground' : sectionErrors.has(sec.id) ? 'border-danger/40 text-danger' : 'bg-card text-muted-foreground')"
                    @click="go(sec.id)"
                >
                    <span class="tabular">{{ i + 1 }}</span> {{ sec.label }}
                    <AlertCircle v-if="sectionErrors.has(sec.id)" class="size-3" />
                </button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[220px_minmax(0,1fr)]">
            <!-- Desktop section nav -->
            <nav class="hidden lg:block" aria-label="Form sections">
                <div class="sticky top-20 space-y-1">
                    <button
                        v-for="(sec, i) in SECTIONS"
                        :key="sec.id"
                        type="button"
                        :class="cn('group flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-[13px] font-medium transition-colors', active === sec.id ? 'bg-card text-foreground shadow-[var(--shadow-card)] ring-1 ring-border' : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground')"
                        @click="go(sec.id)"
                    >
                        <span :class="cn('grid size-6 shrink-0 place-items-center rounded-md text-[11px] font-semibold transition-colors', sectionErrors.has(sec.id) ? 'bg-danger-soft text-danger' : active === sec.id ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground')">
                            <AlertCircle v-if="sectionErrors.has(sec.id)" class="size-3.5" />
                            <component :is="sec.icon" v-else class="size-3.5" />
                        </span>
                        <span class="flex-1 truncate">{{ sec.label }}</span>
                        <span class="tabular text-[11px] text-muted-foreground/60">{{ i + 1 }}</span>
                    </button>
                    <div class="mt-4 rounded-xl border bg-muted/30 p-3 text-xs text-muted-foreground">
                        <span v-if="dirty" class="inline-flex items-center gap-1.5 font-medium text-warning"><span class="size-1.5 rounded-full bg-warning" /> Unsaved changes</span>
                        <span v-else class="inline-flex items-center gap-1.5"><CheckCircle2 class="size-3.5 text-success" /> All changes saved</span>
                    </div>
                </div>
            </nav>

            <div class="min-w-0 space-y-5">
                <!-- 1. Artist info -->
                <FormSection id="account" :index="0" title="Artist info" :description="editing ? 'Account details and contact.' : 'Who the artist is and how they sign in.'" :icon="UserRound" :invalid="sectionErrors.has('account')">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <Field v-slot="{ id: fid, invalid }" label="Full name" required :error="err('name')">
                                <Input :id="fid" v-model="values.name" maxlength="80" :disabled="editing" :invalid="invalid" autocomplete="off">
                                    <template v-if="editing" #leading><Lock /></template>
                                </Input>
                            </Field>
                        </div>
                        <Field v-slot="{ id: fid, invalid }" label="Username" required :error="err('username') ?? (creating ? availabilityError(userAvail) : null)" :hint="creating ? 'Used to sign in and in their public link.' : null">
                            <Input :id="fid" v-model="values.username" maxlength="30" :disabled="editing" :invalid="invalid" autocomplete="off">
                                <template #leading><Lock v-if="editing" /><span v-else class="text-xs">@</span></template>
                                <template v-if="creating && (userAvail.pending || userAvail.result)" #trailing><AvailabilityIcon :state="userAvail" /></template>
                            </Input>
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="Email" required :error="err('email') ?? (creating ? availabilityError(emailAvail) : null)">
                            <Input :id="fid" v-model="values.email" type="email" maxlength="255" :disabled="editing" :invalid="invalid" autocomplete="off">
                                <template v-if="editing" #leading><Lock /></template>
                                <template v-if="creating && (emailAvail.pending || emailAvail.result)" #trailing><AvailabilityIcon :state="emailAvail" /></template>
                            </Input>
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="Mobile phone" required :error="err('phone')">
                            <PhoneInput :id="fid" v-model="values.phone" :invalid="invalid" />
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="Years in trade" required :error="err('yearsInTrade')">
                            <Input :id="fid" v-model="values.yearsInTrade" type="number" min="0" max="80" inputmode="numeric" :invalid="invalid" />
                        </Field>
                        <div v-if="creating" class="sm:col-span-2">
                            <Field v-slot="{ id: fid, invalid }" label="Password (optional)" :error="err('password')" hint="Leave blank to email a set-password link. A password you set here is never emailed.">
                                <PasswordInput :id="fid" v-model="values.password" :invalid="invalid" autocomplete="new-password" />
                                <PasswordStrength v-if="values.password" :value="values.password" />
                            </Field>
                        </div>
                    </div>

                    <Alert v-if="creating && referral" tone="success" :title="`Referral found! Referred by ${referral.referredBy}`">
                        We filled in the name, phone and Instagram from the referral. Creating this artist marks the referral accepted and notifies {{ referral.referredBy }}.
                    </Alert>

                    <div v-if="creating" class="grid gap-3 rounded-xl border bg-muted/30 p-4 text-sm sm:grid-cols-3">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-muted-foreground">Sign-up date</p>
                            <p class="mt-0.5 truncate">{{ today }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-muted-foreground">{{ me.role === 'SALES' ? 'Sales rep email' : 'Created by' }}</p>
                            <p class="mt-0.5 truncate">{{ me.email ?? '—' }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-muted-foreground">Plan on creation</p>
                            <p class="mt-0.5 inline-flex max-w-full items-center gap-1.5 truncate"><Gift class="size-3.5 shrink-0 text-muted-foreground" /><span class="truncate">Limited (2 months)</span></p>
                        </div>
                    </div>
                    <div v-if="dto" class="grid gap-3 rounded-xl border bg-muted/30 p-4 text-sm sm:grid-cols-3">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-muted-foreground">Sign-up date</p>
                            <p class="mt-0.5 truncate">{{ fmtDate(dto.signUpDate) }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-muted-foreground">{{ dto.createdBy?.role === 'SALES' ? 'Sales rep email' : 'Created by' }}</p>
                            <p class="mt-0.5 truncate">{{ dto.creatorEmail }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-muted-foreground">Referred by</p>
                            <p class="mt-0.5 inline-flex max-w-full items-center gap-1.5 truncate"><Gift class="size-3.5 shrink-0 text-muted-foreground" /><span class="truncate">{{ dto.referredByEmail }}</span></p>
                        </div>
                    </div>
                </FormSection>

                <!-- 2. Address -->
                <FormSection id="address" :index="1" title="Address" description="Where the artist works. Clients see the city and state." :icon="MapPin" :invalid="sectionErrors.has('address')">
                    <div class="grid gap-4 sm:grid-cols-6">
                        <div ref="addressWrap" class="sm:col-span-4">
                            <Field v-slot="{ id: fid, invalid }" label="Street address" required :error="err('address')">
                                <Input :id="fid" v-model="values.address" maxlength="160" autocomplete="street-address" placeholder="Start typing an address" :invalid="invalid" />
                            </Field>
                        </div>
                        <div class="sm:col-span-2">
                            <Field v-slot="{ id: fid, invalid }" label="Suite / unit" :error="err('address2')">
                                <Input :id="fid" v-model="values.address2" maxlength="160" autocomplete="address-line2" :invalid="invalid" />
                            </Field>
                        </div>
                        <div class="sm:col-span-2">
                            <Field v-slot="{ id: fid, invalid }" label="City" required :error="err('city')">
                                <Input :id="fid" v-model="values.city" maxlength="80" autocomplete="address-level2" :invalid="invalid" />
                            </Field>
                        </div>
                        <div class="sm:col-span-2">
                            <Field v-slot="{ id: fid, invalid }" label="State" required :error="err('state')">
                                <Select :id="fid" v-model="values.state" :options="stateOptions" placeholder="Choose…" :invalid="invalid" />
                            </Field>
                        </div>
                        <div class="sm:col-span-1">
                            <Field v-slot="{ id: fid, invalid }" label="ZIP code" required :error="err('zipcode')">
                                <Input :id="fid" v-model="values.zipcode" maxlength="10" inputmode="numeric" autocomplete="postal-code" :invalid="invalid" />
                            </Field>
                        </div>
                        <div class="sm:col-span-1">
                            <Field v-slot="{ id: fid, invalid }" label="Country" required :error="err('country')">
                                <Input :id="fid" v-model="values.country" maxlength="60" autocomplete="country-name" :invalid="invalid" />
                            </Field>
                        </div>
                    </div>
                </FormSection>

                <!-- 3. Shop -->
                <FormSection id="shop" :index="2" title="Shop" description="Rates, the shop split and card-fee handling." :icon="Store" :invalid="sectionErrors.has('shop')">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Field v-slot="{ id: fid, invalid }" label="Shop name" required :error="err('shopName')">
                            <Input :id="fid" v-model="values.shopName" maxlength="80" :invalid="invalid" />
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="Shop / studio email" required :error="err('shopEmail')" hint="The Studio Admin (front desk) signs in with this email.">
                            <Input :id="fid" v-model="values.shopEmail" type="email" maxlength="255" :invalid="invalid" />
                        </Field>
                        <div class="sm:col-span-2">
                            <Field v-slot="{ id: fid, invalid }" label="Shop website" :error="err('shopWebsite')">
                                <Input :id="fid" v-model="values.shopWebsite" type="url" maxlength="500" placeholder="https://" :invalid="invalid" />
                            </Field>
                        </div>
                        <Field v-slot="{ id: fid, invalid }" label="Hourly rate" required :error="err('hourlyRate')">
                            <Input :id="fid" v-model="values.hourlyRate" type="number" min="0" max="10000" step="0.01" inputmode="decimal" :invalid="invalid">
                                <template #leading><span class="text-xs">$</span></template>
                            </Input>
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="Shop percentage" required :error="err('shopPercentage')" hint="The shop's share of each sale.">
                            <Input :id="fid" v-model="values.shopPercentage" type="number" min="0" max="100" step="any" inputmode="decimal" :invalid="invalid">
                                <template #trailing><span class="mr-2 text-xs text-muted-foreground">%</span></template>
                            </Input>
                        </Field>
                    </div>
                    <div class="space-y-2">
                        <p class="text-[13px] font-medium">Credit card fees <span class="text-danger">*</span></p>
                        <div class="grid gap-2 sm:grid-cols-3" role="radiogroup">
                            <button
                                v-for="o in CC_FEE_OPTIONS"
                                :key="o.value"
                                type="button"
                                role="radio"
                                :aria-checked="values.ccFees === o.value"
                                :class="cn('rounded-xl border p-3 text-left transition-all', values.ccFees === o.value ? 'border-primary bg-primary-soft/40 ring-1 ring-primary/30' : 'bg-card hover:bg-muted/40')"
                                @click="values.ccFees = o.value"
                            >
                                <span class="flex items-center justify-between gap-2 text-[13px] font-medium">
                                    {{ o.label }}
                                    <span :class="cn('grid size-4 place-items-center rounded-full border', values.ccFees === o.value && 'border-primary bg-primary')">
                                        <span v-if="values.ccFees === o.value" class="size-1.5 rounded-full bg-primary-foreground" />
                                    </span>
                                </span>
                                <span class="mt-1 block text-xs text-muted-foreground">{{ o.hint }}</span>
                            </button>
                        </div>
                        <p v-if="err('ccFees')" class="text-[13px] font-medium text-danger">{{ err('ccFees') }}</p>
                    </div>
                    <div class="sm:max-w-xs">
                        <Field v-slot="{ id: fid, invalid }" label="Card fee percentage" required :error="err('ccFeesPercentage')">
                            <Input :id="fid" v-model="values.ccFeesPercentage" type="number" min="0" max="100" step="any" inputmode="decimal" :invalid="invalid">
                                <template #trailing><span class="mr-2 text-xs text-muted-foreground">%</span></template>
                            </Input>
                        </Field>
                    </div>
                    <StudioAdminCard v-if="dto" :key="dto.id" :path="studioPath(dto.id)" :active="dto.studioAdminActive" :saved-shop-email="dto.profile.shopEmail ?? ''" />
                </FormSection>

                <!-- 4. Payment -->
                <FormSection id="payment" :index="3" title="Payment info" description="Default deposit and how clients can pay." :icon="CreditCard" :invalid="sectionErrors.has('payment')">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Field v-slot="{ id: fid, invalid }" label="Default deposit" required :error="err('depositAmount')">
                            <Input :id="fid" v-model="values.depositAmount" type="number" min="0" max="100000" step="0.01" inputmode="decimal" :invalid="invalid">
                                <template #leading><span class="text-xs">$</span></template>
                            </Input>
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="PayPal name" :error="err('paypalName')">
                            <Input :id="fid" v-model="values.paypalName" maxlength="80" :invalid="invalid" />
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="Zelle email" :error="err('zelleEmail')">
                            <Input :id="fid" v-model="values.zelleEmail" type="email" maxlength="255" :invalid="invalid" />
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="Zelle phone" :error="err('zellePhone')">
                            <PhoneInput :id="fid" v-model="values.zellePhone" :invalid="invalid" />
                        </Field>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_200px]">
                        <div class="space-y-2">
                            <p class="text-[13px] font-medium">Accepted payment methods <span class="text-danger">*</span></p>
                            <ChipGroup v-model="values.paymentMethods" :options="PAYMENT_METHODS" :labels="PAYMENT_METHOD_LABEL" :invalid="Boolean(err('paymentMethods'))" label="Accepted payment methods" />
                            <p v-if="err('paymentMethods')" class="text-[13px] font-medium text-danger">{{ err('paymentMethods') }}</p>
                        </div>
                        <div>
                            <p class="mb-1.5 text-[13px] font-medium">Zelle QR code</p>
                            <FileDrop :model-value="pending.zelleQr ?? null" :current="pending.zelleQr ? null : zelleQrCurrent" :progress="progress.zelleQr ?? null" label="Add QR" hint="Image, 10 MB" @update:model-value="(f) => pick('zelleQr', f)" @error="(m) => toast.error(m)" />
                            <Button v-if="existing('zelleQr') && !pending.zelleQr" variant="ghost" size="xs" class="mt-1 text-muted-foreground" @click="removeExisting('zelleQr')"><Trash2 /> Remove</Button>
                        </div>
                    </div>
                </FormSection>

                <!-- 5. Styles & services -->
                <FormSection id="styles" :index="4" title="Styles & services" description="Specialties, shop amenities, languages and what the artist won't tattoo." :icon="Palette" :invalid="sectionErrors.has('styles')">
                    <div class="space-y-2">
                        <div class="flex items-baseline justify-between">
                            <p class="text-[13px] font-medium">Specialties <span class="text-danger">*</span></p>
                            <span class="text-xs text-muted-foreground">{{ values.specialties.length }}/5 · first one is the main style</span>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            <div v-for="i in 5" :key="i" class="flex items-center gap-2">
                                <span class="tabular w-4 text-xs text-muted-foreground">{{ i }}</span>
                                <Select
                                    class="min-w-0 flex-1"
                                    :model-value="values.specialties[i - 1] ? String(values.specialties[i - 1]) : ''"
                                    :options="specialtyOptions(i - 1)"
                                    :placeholder="i === 1 ? 'Main specialty' : 'Optional'"
                                    :disabled="i - 1 > values.specialties.length"
                                    :invalid="i === 1 && Boolean(err('specialties'))"
                                    @update:model-value="(v) => setSpecialty(i - 1, v)"
                                />
                            </div>
                        </div>
                        <p v-if="err('specialties')" class="text-[13px] font-medium text-danger">{{ err('specialties') }}</p>
                    </div>

                    <div class="space-y-2">
                        <p class="text-[13px] font-medium">Amenities & services</p>
                        <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                            <ToggleTile v-for="a in FORM_AMENITIES" :key="a.key" v-model="values.amenities[a.key]" :label="a.label" />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p class="text-[13px] font-medium">Languages spoken <span class="text-danger">*</span></p>
                        <ChipGroup v-model="values.languages" :options="LANGUAGES" :invalid="Boolean(err('languages'))" label="Languages spoken" />
                        <p v-if="err('languages')" class="text-[13px] font-medium text-danger">{{ err('languages') }}</p>
                    </div>
                    <div class="space-y-2">
                        <div>
                            <p class="text-[13px] font-medium">Won't do</p>
                            <p class="text-xs text-muted-foreground">Clients see these before requesting a quote.</p>
                        </div>
                        <ChipGroup v-model="values.wontDo" :options="WONT_DO" label="Won't do" />
                    </div>
                    <div class="space-y-2">
                        <p class="text-[13px] font-medium">Unique offerings</p>
                        <ChipGroup v-model="values.uniqueOfferings" :options="UNIQUE_OFFERINGS" label="Unique offerings" />
                    </div>
                </FormSection>

                <!-- 6. Social & media -->
                <FormSection id="social" :index="5" title="Social & media" description="Links, an intro video and a virtual tour of the shop." :icon="Share2" :invalid="sectionErrors.has('social')">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Field v-slot="{ id: fid, invalid }" label="Instagram" :error="err('instaHandle')">
                            <Input :id="fid" v-model="values.instaHandle" maxlength="255" placeholder="@handle or profile URL" :invalid="invalid" />
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="Facebook" :error="err('facebookHandle')">
                            <Input :id="fid" v-model="values.facebookHandle" maxlength="255" placeholder="Page URL" :invalid="invalid" />
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="YouTube" :error="err('youtubeHandle')">
                            <Input :id="fid" v-model="values.youtubeHandle" maxlength="255" placeholder="Channel URL" :invalid="invalid" />
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="X / Twitter" :error="err('twitterHandle')">
                            <Input :id="fid" v-model="values.twitterHandle" maxlength="255" placeholder="Profile URL" :invalid="invalid" />
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="Google Maps link" :error="err('googleMapUrl')">
                            <Input :id="fid" v-model="values.googleMapUrl" type="url" maxlength="2000" placeholder="https://maps.google.com/…" :invalid="invalid" />
                        </Field>
                        <Field v-slot="{ id: fid, invalid }" label="Yelp link" :error="err('yelpUrl')">
                            <Input :id="fid" v-model="values.yelpUrl" type="url" maxlength="500" placeholder="https://www.yelp.com/biz/…" :invalid="invalid" />
                        </Field>
                    </div>

                    <div class="space-y-3 rounded-xl border p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="inline-flex items-center gap-2 text-sm font-medium">
                                <Clapperboard class="size-4 text-muted-foreground" /> Introduction video
                                <Badge tone="accent">Premium or higher</Badge>
                            </p>
                            <div class="inline-flex rounded-lg bg-muted p-0.5 text-[13px]" role="radiogroup">
                                <button
                                    v-for="[v, l] in INTRO_TYPES"
                                    :key="l"
                                    type="button"
                                    role="radio"
                                    :aria-checked="(values.introVideoType ?? null) === v"
                                    :class="cn('h-7 rounded-md px-2.5 font-medium transition-all', (values.introVideoType ?? null) === v ? 'bg-card shadow-[var(--shadow-card)]' : 'text-muted-foreground')"
                                    @click="values.introVideoType = v"
                                >
                                    {{ l }}
                                </button>
                            </div>
                        </div>
                        <p v-if="err('introVideoType')" class="text-[13px] font-medium text-danger">{{ err('introVideoType') }}</p>
                        <template v-if="values.introVideoType === 'UPLOAD'">
                            <div v-if="existing('introVideo') && !pending.introVideo" class="space-y-2">
                                <video :src="existing('introVideo').url" controls class="max-h-64 w-full rounded-lg bg-black" preload="metadata" />
                                <div class="flex gap-2">
                                    <Button variant="outline" size="sm" @click="removeExisting('introVideo')"><Trash2 /> Remove video</Button>
                                </div>
                            </div>
                            <FileDrop
                                v-else
                                :model-value="pending.introVideo ?? null"
                                accept="video/mp4,video/quicktime,video/webm"
                                :max-mb="50"
                                :progress="progress.introVideo ?? null"
                                label="Drop a video or click to browse"
                                hint="MP4, MOV or WebM, up to 50 MB"
                                @update:model-value="(f) => pick('introVideo', f)"
                                @error="(m) => toast.error(m)"
                            />
                        </template>
                        <Field v-if="values.introVideoType === 'LINK'" v-slot="{ id: fid, invalid }" label="Video link or embed code" :error="err('introVideoLink')">
                            <Textarea :id="fid" v-model="values.introVideoLink" :maxlength="2000" rows="3" class="min-h-20 font-mono text-xs" placeholder="https://youtu.be/… or <iframe …>" :invalid="invalid" />
                        </Field>
                    </div>

                    <p v-if="!dto" class="rounded-xl border border-dashed border-[var(--card-border)] p-4 text-[13px] text-muted-foreground">Save the artist first, then come back here to build their own 360° studio tour.</p>
                    <Field v-slot="{ id: fid, invalid }" label="Tour link" :error="err('matterportVirtualTour')">
                        <Textarea :id="fid" v-model="values.matterportVirtualTour" :maxlength="5000" rows="2" class="min-h-16 font-mono text-xs" placeholder="https://kuula.co/share/… or https://my.matterport.com/show/?m=…" :invalid="invalid" />
                    </Field>
                    <TourLinkPreview :value="values.matterportVirtualTour ?? ''" />
                </FormSection>

                <!-- 7. Licenses -->
                <FormSection
                    id="licenses"
                    :index="6"
                    title="Licenses"
                    description="Bloodborne Pathogen certificate and tattoo license. We remind the artist 15 days and 1 day before the BBP expires."
                    :icon="FileBadge"
                    :invalid="sectionErrors.has('licenses')"
                >
                    <template v-if="ai" #aside><Badge tone="info"><Sparkles class="mr-1 size-3" /> AI date reading</Badge></template>
                    <div class="grid gap-5 md:grid-cols-2">
                        <DocBlock
                            title="Bloodborne Pathogen (BBP) certificate"
                            :file="pending.bbp ?? null"
                            :existing="existing('bbp')"
                            :progress="progress.bbp ?? null"
                            :ai="aiState.bbp"
                            @pick="(f) => pickDoc('bbp', f)"
                            @remove="removeExisting('bbp')"
                            @error="(m) => toast.error(m)"
                        >
                            <Field v-slot="{ id: fid, invalid }" label="Expiration date" :required="Boolean(pending.bbp || existing('bbp'))" :error="err('bbpExpiration')">
                                <DatePicker :id="fid" v-model="values.bbpExpiration" clearable placeholder="MM/DD/YYYY" :invalid="invalid" />
                            </Field>
                        </DocBlock>
                        <DocBlock
                            title="Tattoo license"
                            :file="pending.license ?? null"
                            :existing="existing('license')"
                            :progress="progress.license ?? null"
                            :ai="aiState.license"
                            @pick="(f) => pickDoc('license', f)"
                            @remove="removeExisting('license')"
                            @error="(m) => toast.error(m)"
                        >
                            <Field v-slot="{ id: fid, invalid }" label="Expires (month and year)" :error="err('licenseExpiration')">
                                <Input :id="fid" v-model="values.licenseExpiration" type="month" min="2020-01" max="2040-12" :invalid="invalid" />
                            </Field>
                        </DocBlock>
                    </div>
                </FormSection>

                <!-- 8. Hours -->
                <FormSection id="hours" :index="7" title="Business hours" description="Used for booking slots. Closed days can't be booked." :icon="CalendarClock" :invalid="sectionErrors.has('hours')">
                    <HoursEditor v-model="values.hours" :errors="hoursErrors" :disabled="saving" />
                </FormSection>
            </div>
        </div>

        <!-- Sticky action bar -->
        <div class="sticky bottom-[4.25rem] z-30 -mx-4 mt-6 border-t bg-background/90 backdrop-blur-xl sm:-mx-6 lg:bottom-0 lg:-mx-8">
            <div class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                <p class="hidden min-w-0 truncate text-[13px] text-muted-foreground sm:block">
                    <span v-if="saving" class="inline-flex items-center gap-2 font-medium text-foreground"><Spinner class="size-3.5" /> {{ phase }}…</span>
                    <span v-else-if="dirty" class="inline-flex items-center gap-1.5 font-medium text-warning"><span class="size-1.5 rounded-full bg-warning" /> You have unsaved changes</span>
                    <template v-else>No changes yet</template>
                </p>
                <div class="ml-auto flex gap-2">
                    <Button variant="outline" :disabled="saving" @click="cancel">{{ self ? 'Discard' : 'Cancel' }}</Button>
                    <Button type="submit" :loading="saving" :loading-text="phase ?? 'Saving'" :disabled="self && !dirty"><BadgeCheck /> {{ creating ? 'Create artist' : 'Save changes' }}</Button>
                </div>
            </div>
        </div>
    </form>
</template>
