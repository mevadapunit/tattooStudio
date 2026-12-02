<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import {
    Activity, AlertTriangle, CalendarDays, ExternalLink, FileText, Gift, Images, KeyRound, Lock, LockOpen, LogIn, Mail, MailPlus,
    MessageSquareQuote, Pencil, Phone, Share2, Trash2, UserX, Users,
} from 'lucide-vue-next';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth';
import { toast } from '@/lib/toast';
import { fmtAgo, fmtDate, fmtDateTime } from '@/lib/format';
import { money } from '@/lib/utils';
import { AMENITIES, CC_FEES, PAYMENT_LABEL, artistsBase, formatPhone, href } from '@/lib/artists/options';
import { deleteArtist, sendArtistInvite, signInAsArtist, toggleHold } from '@/lib/artists/actions';
import { useRequest } from '@/composables/useRequest';
import PageHeader from '@/components/data/PageHeader.vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadError from '@/components/ui/LoadError.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatCard from '@/components/ui/StatCard.vue';
import Tabs from '@/components/ui/Tabs.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import ChangePasswordModal from '@/components/artists/ChangePasswordModal.vue';
import ExpiryBadge from '@/components/artists/ExpiryBadge.vue';
import HoursSummary from '@/components/artists/HoursSummary.vue';
import ArtistStatusBadge from '@/components/artists/list/ArtistStatusBadge.vue';
import DocCard from '@/components/artists/detail/DocCard.vue';
import LocalTable from '@/components/artists/detail/LocalTable.vue';
import MetaModal from '@/components/artists/detail/MetaModal.vue';
import SignatureImage from '@/components/artists/detail/SignatureImage.vue';

/** Admin › Artist detail and Sales › My artist detail (tattoome-next ArtistDetail). */
const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();
const base = artistsBase();
const isAdmin = computed(() => auth.user?.role === 'ADMIN');
const r = useRequest(() => api.get(`/artists/${props.id}`), { deps: () => props.id });
const a = computed(() => r.data.value);
const p = computed(() => a.value?.profile ?? {});
const tab = ref('overview');
const pwFor = ref(null);
const metaOpen = ref(false);
const busy = ref(null);

const ccMode = computed(() => CC_FEES.find((o) => o.value === p.value.ccFees)?.label ?? '—');
const current = computed(() => a.value?.subscriptions.find((s) => s.isPlanActive));
const paid = computed(() => (a.value?.subscriptions ?? []).reduce((s, x) => s + x.amountPaid, 0));
const docsWarn = computed(() => {
    const l = a.value?.licenses;
    if (!l) return false;
    return [l.bbpExpiration, l.licenseExpiration].some((d) => !d || new Date(`${d}T12:00:00`).getTime() - Date.now() < 30 * 86400000);
});
const tabs = computed(() => [
    { value: 'overview', label: 'Overview' },
    { value: 'shop', label: 'Shop' },
    { value: 'payment', label: 'Payment info' },
    { value: 'documents', label: 'Documents' },
    { value: 'subscription', label: 'Subscription' },
    { value: 'activity', label: 'Activity', count: a.value?.activity.length ?? 0 },
]);
const address = computed(() => [p.value.address, p.value.address2, p.value.city, p.value.state, p.value.zipcode, p.value.country].filter(Boolean).join(', ') || null);
const shopAddress = computed(() => [p.value.address, p.value.address2, p.value.city, p.value.state, p.value.zipcode].filter(Boolean).join(', ') || null);
const instagram = computed(() => {
    const h = p.value.instaHandle;
    return h && !/^https?:/i.test(h) ? `https://instagram.com/${String(h).replace(/^@/, '')}` : h;
});
const social = computed(() => [
    { label: 'Instagram', url: href(instagram.value) },
    { label: 'Facebook', url: href(p.value.facebookHandle) },
    { label: 'YouTube', url: href(p.value.youtubeHandle) },
    { label: 'X / Twitter', url: href(p.value.twitterHandle) },
    { label: 'Google Maps', url: href(p.value.googleMapUrl), text: 'Open map' },
    { label: 'Yelp', url: href(p.value.yelpUrl), text: 'Open Yelp' },
]);
const STUDIO_SLOT = 'value-Studio Admin';
const fmtDay = (v) => (v ? fmtDate(v) : '—');

async function hold() {
    busy.value = 'hold';
    const res = await toggleHold(a.value, { detail: true });
    busy.value = null;
    if (res) a.value.accountHold = res.accountHold;
}
async function signIn() {
    busy.value = 'signin';
    await signInAsArtist(a.value, { detail: true });
    busy.value = null;
}
async function remove() {
    if (await deleteArtist(a.value)) router.push(base);
}
function openPdf(e) {
    if (!a.value.agreement?.pdf?.missing) return;
    e.preventDefault();
    toast.error("The signed agreement PDF can't be found on the server.");
}

const SUB_COLUMNS = [
    { key: 'plan', label: 'Plan', sortKey: 'plan', sortValue: (s) => s.badge.label, primary: true },
    { key: 'status', label: 'Status', sortKey: 'status', sortValue: (s) => s.status },
    { key: 'paid', label: 'Paid', align: 'right', sortKey: 'paid', sortValue: (s) => s.amountPaid },
    { key: 'started', label: 'Started', sortKey: 'started', sortValue: (s) => s.subscriptionDate ?? s.createdAt },
    { key: 'expires', label: 'Expires', sortKey: 'expires', sortValue: (s) => s.expiresAt },
    { key: 'created', label: 'Created', sortKey: 'created', sortValue: (s) => s.createdAt, hideOnMobile: true },
];
const ACTIVITY_COLUMNS = [
    { key: 'what', label: 'Event', primary: true },
    { key: 'who', label: 'By', sortKey: 'who', sortValue: (e) => e.actor },
    { key: 'at', label: 'When', sortKey: 'at', sortValue: (e) => e.at },
];
</script>

<template>
    <div v-if="r.error.value">
        <PageHeader title="Artist" :back="{ to: base, label: 'Artists' }" />
        <Card>
            <EmptyState
                :icon="UserX"
                :title="r.error.value.status === 404 ? 'Artist not found' : 'Couldn\'t load this artist'"
                :body="r.error.value.status === 404 ? 'They may have been deleted, or they aren\'t one of your artists.' : 'Please try again.'"
            >
                <template #action><Button variant="outline" size="sm" :to="base">Back to artists</Button></template>
            </EmptyState>
        </Card>
    </div>

    <div v-else-if="!a" class="space-y-5">
        <Skeleton class="h-5 w-24" />
        <div class="card overflow-hidden">
            <Skeleton class="h-20 rounded-none" />
            <div class="-mt-10 flex items-end gap-4 p-5">
                <Skeleton class="size-20 rounded-full ring-4 ring-card" />
                <div class="flex-1 space-y-2">
                    <Skeleton class="h-6 w-56" />
                    <Skeleton class="h-4 w-80 max-w-full" />
                </div>
            </div>
        </div>
        <Skeleton class="h-10 w-full max-w-xl" />
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-5"><Skeleton v-for="i in 5" :key="i" class="h-24 rounded-xl" /></div>
        <Skeleton class="h-80 rounded-xl" />
    </div>

    <div v-else class="space-y-5">
        <PageHeader title="Artist" :back="{ to: base, label: 'Artists' }" />

        <!-- Header card -->
        <Card class="animate-rise overflow-hidden">
            <div class="h-20 bg-gradient-to-r from-primary/15 via-accent/10 to-transparent" aria-hidden="true" />
            <div class="-mt-12 flex flex-col gap-4 p-5 sm:flex-row sm:items-end">
                <UserAvatar :name="a.name" :src="a.avatarUrl" class="size-20 text-xl ring-4 ring-card" />
                <div class="min-w-0 flex-1 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-semibold tracking-tight">{{ a.name }}</h2>
                        <Badge :tone="a.plan.tone">{{ a.plan.label }}</Badge>
                        <ArtistStatusBadge :a="a" />
                        <Badge v-if="a.invitePending && !a.lastLoginAt" tone="warning">Invite pending</Badge>
                    </div>
                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-[13px] text-muted-foreground">
                        <span>@{{ a.username }}</span>
                        <a :href="`mailto:${a.email}`" class="inline-flex min-w-0 items-center gap-1.5 break-all hover:text-foreground"><Mail class="size-3.5 shrink-0" /> {{ a.email }}</a>
                        <a v-if="a.phoneFormatted" :href="`tel:+1${String(a.phone).replace(/\D/g, '').slice(-10)}`" class="tabular inline-flex items-center gap-1.5 hover:text-foreground"><Phone class="size-3.5" /> {{ a.phoneFormatted }}</a>
                        <span>Joined {{ fmtDate(a.signUpDate) }}</span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button size="sm" :to="`${base}/${a.id}/edit`"><Pencil /> Edit</Button>
                    <Button
                        variant="outline"
                        size="sm"
                        :loading="busy === 'signin'"
                        loading-text="Signing in"
                        :disabled="!a.isActive || a.accountHold"
                        :title="a.accountHold ? 'Release the hold to sign in as this artist' : undefined"
                        @click="signIn"
                    >
                        <LogIn /> Login as artist
                    </Button>
                    <Button variant="outline" size="sm" :loading="busy === 'hold'" @click="hold">
                        <LockOpen v-if="a.accountHold" /><Lock v-else /> {{ a.accountHold ? 'Release hold' : 'Hold' }}
                    </Button>
                    <RowMenu label="More actions">
                        <MenuItem :icon="KeyRound" @select="pwFor = a">Change password</MenuItem>
                        <MenuItem :icon="MailPlus" @select="sendArtistInvite(a)">Send set-password link</MenuItem>
                        <MenuItem :icon="Share2" @select="metaOpen = true">Meta credentials</MenuItem>
                        <template v-if="isAdmin">
                            <MenuSeparator />
                            <MenuItem :icon="Trash2" tone="danger" @select="remove">Delete artist</MenuItem>
                        </template>
                    </RowMenu>
                </div>
            </div>
        </Card>

        <Alert v-if="a.accountHold" tone="warning" title="This account is on hold">The artist can't use the artist panel or Studio Admin until you release the hold.</Alert>
        <Alert v-if="!a.artistVerified" tone="info" title="Agreement not signed yet">The artist will be asked to sign the image license agreement the next time they sign in.</Alert>

        <Tabs v-model="tab" :tabs="tabs">
            <template #overview>
                <div class="space-y-5">
                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                        <StatCard label="Quotes" :value="a.stats.quotes" :icon="MessageSquareQuote" style="--i: 0" />
                        <StatCard label="Appointments" :value="a.stats.appointments" :icon="CalendarDays" style="--i: 1" />
                        <StatCard label="Customers" :value="a.stats.customers" :icon="Users" style="--i: 2" />
                        <StatCard label="Artworks" :value="a.stats.artworks" :icon="Images" style="--i: 3" />
                        <StatCard label="Referrals made" :value="a.stats.referrals" :icon="Gift" style="--i: 4" />
                    </div>
                    <div class="grid gap-5 lg:grid-cols-3">
                        <Card class="lg:col-span-2">
                            <CardHeader title="Artist information" />
                            <CardBody>
                                <DescriptionList
                                    :items="[
                                        { label: 'Full name', value: a.name },
                                        { label: 'Username', value: `@${a.username}` },
                                        { label: 'Email', value: a.email },
                                        { label: 'Phone', value: a.phoneFormatted || null },
                                        { label: 'Years in trade', value: String(p.yearsInTrade ?? '—') },
                                        { label: 'Sign-up date', value: fmtDate(a.signUpDate) },
                                        { label: a.createdBy?.role === 'SALES' ? 'Sales rep' : 'Created by', value: a.createdBy ? `${a.createdBy.name} (${a.createdBy.email})` : 'Admin' },
                                        { label: 'Referred by', value: a.referredByEmail },
                                        { label: 'Last sign-in', value: a.lastLoginAt ? fmtAgo(a.lastLoginAt) : 'Never' },
                                        { label: 'Address', value: address, full: true },
                                    ]"
                                />
                            </CardBody>
                        </Card>
                        <Card>
                            <CardHeader title="Business hours" />
                            <CardBody><HoursSummary :hours="a.hours" /></CardBody>
                        </Card>
                    </div>

                    <Card>
                        <CardHeader title="Styles & services" />
                        <CardBody class="space-y-5">
                            <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                                <div v-for="row in [
                                    { label: 'Specialties', items: a.specialtyNames, full: true },
                                    { label: 'Languages', items: p.languages },
                                    { label: 'Unique offerings', items: p.uniqueOfferings },
                                    { label: 'Won\'t do', items: p.wontDo, full: true },
                                ]" :key="row.label" :class="['min-w-0', row.full && 'sm:col-span-2']">
                                    <dt class="text-xs font-medium text-muted-foreground">{{ row.label }}</dt>
                                    <dd class="mt-1 text-sm">
                                        <div v-if="row.items.length" class="flex flex-wrap gap-1.5"><Badge v-for="i in row.items" :key="i">{{ i }}</Badge></div>
                                        <span v-else class="text-muted-foreground">—</span>
                                    </dd>
                                </div>
                            </dl>
                            <div>
                                <p class="mb-2 text-xs font-medium text-muted-foreground">Amenities</p>
                                <div class="grid gap-1.5 sm:grid-cols-2 lg:grid-cols-3">
                                    <div
                                        v-for="am in AMENITIES"
                                        :key="am.key"
                                        :class="['flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-[13px]', p.amenities[am.key] ? 'bg-success-soft' : 'bg-muted/40 text-muted-foreground']"
                                    >
                                        <span :class="['size-1.5 rounded-full', p.amenities[am.key] ? 'bg-success' : 'bg-muted-foreground/40']" />
                                        {{ am.label }}
                                        <span class="ml-auto text-xs font-medium">{{ p.amenities[am.key] ? 'Yes' : 'No' }}</span>
                                    </div>
                                </div>
                            </div>
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Social & media" />
                        <CardBody class="space-y-5">
                            <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                                <div v-for="s in social" :key="s.label" class="min-w-0">
                                    <dt class="text-xs font-medium text-muted-foreground">{{ s.label }}</dt>
                                    <dd class="mt-0.5 text-sm">
                                        <a v-if="s.url" :href="s.url" target="_blank" rel="noreferrer" class="inline-flex max-w-full items-center gap-1 truncate text-primary hover:underline">
                                            <span class="truncate">{{ s.text ?? s.url.replace(/^https?:\/\/(www\.)?/, '') }}</span><ExternalLink class="size-3 shrink-0" />
                                        </a>
                                        <span v-else class="text-muted-foreground">—</span>
                                    </dd>
                                </div>
                            </dl>
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <p class="mb-2 text-xs font-medium text-muted-foreground">Introduction video</p>
                                    <video v-if="a.files.introVideo?.url" :src="a.files.introVideo.url" controls preload="metadata" class="max-h-60 w-full rounded-lg bg-black" />
                                    <p v-else-if="p.introVideoType === 'LINK' && p.introVideoLink" class="break-all rounded-lg bg-muted/40 p-3 font-mono text-xs">{{ p.introVideoLink }}</p>
                                    <p v-else class="text-sm text-muted-foreground">No video</p>
                                </div>
                                <div>
                                    <p class="mb-2 text-xs font-medium text-muted-foreground">Virtual tour link</p>
                                    <p v-if="p.matterportVirtualTour" class="break-all rounded-lg bg-muted/40 p-3 font-mono text-xs">{{ p.matterportVirtualTour }}</p>
                                    <p v-else class="text-sm text-muted-foreground">No virtual tour</p>
                                </div>
                            </div>
                        </CardBody>
                    </Card>
                </div>
            </template>

            <template #shop>
                <Card>
                    <CardHeader title="Shop information" />
                    <CardBody>
                        <DescriptionList
                            :items="[
                                { label: 'Shop name', value: p.shopName || null },
                                { label: 'Shop email', value: p.shopEmail || null },
                                { label: 'Website' },
                                { label: 'Hourly rate', value: money(Number(p.hourlyRate ?? 0)) },
                                { label: 'Shop percentage', value: `${Number(p.shopPercentage ?? 0)}%` },
                                { label: 'Credit card fees', value: ccMode },
                                { label: 'Card fee percentage', value: `${Number(p.ccFeesPercentage ?? 0)}%` },
                                { label: 'Studio Admin' },
                                { label: 'Shop address', value: shopAddress, full: true },
                            ]"
                        >
                            <template #value-Website>
                                <a v-if="p.shopWebsite" :href="href(p.shopWebsite)" target="_blank" rel="noreferrer" class="inline-flex max-w-full items-center gap-1 truncate text-primary hover:underline">
                                    <span class="truncate">{{ p.shopWebsite.replace(/^https?:\/\/(www\.)?/, '') }}</span><ExternalLink class="size-3 shrink-0" />
                                </a>
                                <span v-else class="text-muted-foreground">—</span>
                            </template>
                            <template #[STUDIO_SLOT]>
                                <Badge v-if="a.studioAdminActive" tone="success" dot>Active</Badge>
                                <Badge v-else>Not set up</Badge>
                            </template>
                        </DescriptionList>
                    </CardBody>
                </Card>
            </template>

            <template #payment>
                <Card>
                    <CardHeader title="Payment information" description="How clients pay this artist." />
                    <CardBody class="grid gap-6 md:grid-cols-[1fr_auto]">
                        <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                            <div v-for="row in [
                                { label: 'Default deposit', value: money(Number(p.depositAmount ?? 0)) },
                                { label: 'PayPal name', value: p.paypalName },
                                { label: 'Zelle email', value: p.zelleEmail },
                                { label: 'Zelle phone', value: formatPhone(p.zellePhone) },
                            ]" :key="row.label" class="min-w-0">
                                <dt class="text-xs font-medium text-muted-foreground">{{ row.label }}</dt>
                                <dd class="mt-0.5 break-words text-sm"><span v-if="row.value">{{ row.value }}</span><span v-else class="text-muted-foreground">—</span></dd>
                            </div>
                            <div class="min-w-0 sm:col-span-2">
                                <dt class="text-xs font-medium text-muted-foreground">Accepted payment methods</dt>
                                <dd class="mt-1 text-sm">
                                    <div v-if="p.paymentMethods.length" class="flex flex-wrap gap-1.5"><Badge v-for="m in p.paymentMethods" :key="m">{{ PAYMENT_LABEL[m] ?? m }}</Badge></div>
                                    <span v-else class="text-muted-foreground">—</span>
                                </dd>
                            </div>
                        </dl>
                        <div>
                            <p class="mb-2 text-xs font-medium text-muted-foreground">Zelle QR code</p>
                            <img v-if="a.files.zelleQr?.url" :src="a.files.zelleQr.url" alt="Zelle QR code" class="size-40 rounded-xl border object-contain p-2" />
                            <div v-else class="grid size-40 place-items-center rounded-xl border border-dashed text-xs text-muted-foreground">No QR code</div>
                        </div>
                    </CardBody>
                </Card>
            </template>

            <template #documents>
                <div class="space-y-5">
                    <div class="grid gap-5 md:grid-cols-2">
                        <DocCard title="Bloodborne Pathogen certificate" :file="a.files.bbp"><template #badge><ExpiryBadge :day="a.licenses.bbpExpiration" /></template></DocCard>
                        <DocCard title="Tattoo license" :file="a.files.license"><template #badge><ExpiryBadge :day="a.licenses.licenseExpiration" month-only /></template></DocCard>
                    </div>
                    <Card>
                        <CardHeader title="Image license agreement">
                            <template v-if="a.agreement?.pdf" #actions>
                                <Button variant="outline" size="sm" :href="a.agreement.pdf.url ?? '#'" target="_blank" rel="noreferrer" @click="openPdf"><FileText /> Download PDF</Button>
                            </template>
                        </CardHeader>
                        <CardBody>
                            <div v-if="a.agreement" class="flex flex-col gap-4 sm:flex-row sm:items-center">
                                <SignatureImage v-if="a.agreement.signature" :file="a.agreement.signature" alt="Signature" class="h-20 w-56" />
                                <DescriptionList
                                    class="flex-1"
                                    :items="[
                                        { label: 'Signed by', value: a.agreement.artistName },
                                        { label: 'Email', value: a.agreement.artistEmail },
                                        { label: 'Signed', value: a.agreement.signedAt ? fmtDateTime(a.agreement.signedAt) : null },
                                    ]"
                                />
                            </div>
                            <p v-else class="text-sm text-muted-foreground">{{ a.artistVerified ? 'Verified before agreements were stored electronically.' : 'Not signed yet.' }}</p>
                        </CardBody>
                    </Card>
                    <p v-if="docsWarn" class="inline-flex items-center gap-1.5 text-[13px] text-muted-foreground"><AlertTriangle class="size-3.5 text-warning" /> A document is missing a date, expired or expires within 30 days.</p>
                </div>
            </template>

            <template #subscription>
                <div class="space-y-5">
                    <div class="grid gap-3 sm:grid-cols-3">
                        <StatCard label="Current plan" :value="a.plan.label" :hint="a.planExpiresAt ? `Expires ${fmtDay(a.planExpiresAt)}` : 'No active plan'" />
                        <StatCard label="Status" :value="current?.status ?? '—'" />
                        <StatCard label="Paid to date" :value="money(paid)" />
                    </div>
                    <Card class="overflow-hidden">
                        <CardHeader title="Subscription history" description="Latest 12 plan records" class="border-b-0">
                            <template v-if="isAdmin" #actions><Button variant="outline" size="sm" :to="`/admin/subscriptions?artistId=${a.id}`">Manage</Button></template>
                        </CardHeader>
                        <LocalTable :rows="a.subscriptions" :columns="SUB_COLUMNS" default-sort="-started" :row-class="(s) => s.isPlanActive && 'bg-primary-soft/30'" :empty="{ title: 'No subscription records' }">
                            <template #cell-plan="{ row }">
                                <span class="inline-flex items-center gap-2">
                                    <Badge :tone="row.badge.tone">{{ row.badge.label }}</Badge>
                                    <span v-if="row.isPlanActive" class="text-xs font-medium text-primary">Current</span>
                                </span>
                            </template>
                            <template #cell-status="{ row }"><span class="text-muted-foreground">{{ row.status ?? '—' }}</span></template>
                            <template #cell-paid="{ row }">{{ money(row.amountPaid) }}</template>
                            <template #cell-started="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDay(row.subscriptionDate) }}</span></template>
                            <template #cell-expires="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDay(row.expiresAt) }}</span></template>
                            <template #cell-created="{ row }"><span class="whitespace-nowrap text-muted-foreground">{{ fmtDateTime(row.createdAt) }}</span></template>
                        </LocalTable>
                    </Card>
                </div>
            </template>

            <template #activity>
                <Card class="overflow-hidden">
                    <CardHeader title="Activity" description="Account events and staff actions" class="border-b-0" />
                    <LocalTable
                        :rows="a.activity"
                        :columns="ACTIVITY_COLUMNS"
                        :row-key="(e) => `${e.action}-${e.id}`"
                        default-sort="-at"
                        :search="(e) => `${e.label} ${e.actor}`"
                        search-placeholder="Search events or people"
                        :empty="{ title: 'No activity yet', icon: Activity }"
                    >
                        <template #cell-what="{ row }"><span class="font-medium">{{ row.label }}</span></template>
                        <template #cell-who="{ row }">{{ row.actor }}</template>
                        <template #cell-at="{ row }"><span class="whitespace-nowrap text-muted-foreground" :title="fmtAgo(row.at)">{{ fmtDateTime(row.at) }}</span></template>
                    </LocalTable>
                </Card>
            </template>
        </Tabs>
    </div>

    <ChangePasswordModal v-model:artist="pwFor" />
    <MetaModal v-if="a" v-model:open="metaOpen" :artist-id="a.id" />
</template>
