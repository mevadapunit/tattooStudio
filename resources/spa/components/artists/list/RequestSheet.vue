<script setup>
import { ref, watch } from 'vue';
import { AtSign, CheckCircle2, ExternalLink, Mail, MapPin, Phone, Trash2, UserCheck, XCircle } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { fmtAgo, fmtDateTime } from '@/lib/format';
import Button from '@/components/ui/Button.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import Sheet from '@/components/ui/Sheet.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import RequestStatusBadge from './RequestStatusBadge.vue';

/** One artist request in a slide-over (tattoome-next RequestSheet). v-model:id = request id or null. */
const id = defineModel('id', { type: Number, default: null });
defineProps({ approving: { type: Number, default: null } });
const emit = defineEmits(['approve', 'reject', 'delete']);
const r = ref(null);
const REFERRER = 'value-Referrer email';

async function load() {
    r.value = null;
    if (id.value == null) return;
    try {
        r.value = await api.get(`/artist-requests/${id.value}`);
    } catch (e) {
        toast.error(e.message);
        id.value = null;
    }
}
watch(id, load, { immediate: true });
defineExpose({ reload: load });
const tel = (p) => `tel:+1${String(p ?? '').replace(/\D/g, '').slice(-10)}`;
const handle = (x) => x?.replace(/^https?:\/\/(www\.)?instagram\.com\//i, '').replace(/\/.*$/, '') || x;
</script>

<template>
    <Sheet :open="id != null" :title="r ? r.name : 'Artist request'" :description="r ? `Submitted ${fmtAgo(r.createdAt)}` : null" @update:open="(v) => !v && (id = null)">
        <div v-if="!r" class="space-y-5">
            <div class="flex items-center gap-3">
                <Skeleton class="size-12 rounded-full" />
                <div class="flex-1 space-y-2">
                    <Skeleton class="h-4 w-40" />
                    <Skeleton class="h-3 w-24" />
                </div>
            </div>
            <Skeleton class="h-24 w-full" />
            <Skeleton class="h-24 w-full" />
        </div>
        <div v-else class="space-y-6">
            <div class="flex items-center gap-3">
                <UserAvatar :name="r.name" class="size-12" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-base font-semibold">{{ r.name }}</p>
                    <p class="truncate text-sm text-muted-foreground">@{{ r.username }}</p>
                </div>
                <RequestStatusBadge :status="r.status" />
            </div>

            <div v-if="r.status === 'approved' || r.status === 'rejected'" class="rounded-xl border bg-muted/40 p-3.5 text-sm">
                <p class="font-medium">{{ r.status === 'approved' ? 'Approved' : 'Rejected' }} {{ r.decidedAt ? fmtAgo(r.decidedAt) : '' }}</p>
                <p v-if="r.status === 'approved'" class="mt-0.5 text-muted-foreground">The requester was emailed. Finish creating their artist account.</p>
                <p v-if="r.status === 'rejected' && r.rejectReason" class="mt-0.5 text-muted-foreground">“{{ r.rejectReason }}”</p>
            </div>

            <section class="space-y-3">
                <h3 class="text-[13px] font-semibold uppercase tracking-wide text-muted-foreground">Contact</h3>
                <ul class="space-y-2.5 text-sm">
                    <li class="flex items-center gap-2.5"><Mail class="size-4 text-muted-foreground" /><a :href="`mailto:${r.email}`" class="break-all text-primary hover:underline">{{ r.email }}</a></li>
                    <li class="flex items-center gap-2.5"><Phone class="size-4 text-muted-foreground" /><a :href="tel(r.phone)" class="tabular hover:underline">{{ r.phoneFormatted || r.phone }}</a></li>
                    <li class="flex items-center gap-2.5">
                        <AtSign class="size-4 text-muted-foreground" />
                        <a v-if="r.instagramUrl" :href="r.instagramUrl" target="_blank" rel="noreferrer" class="inline-flex items-center gap-1 text-primary hover:underline">{{ handle(r.instagram) }} <ExternalLink class="size-3" /></a>
                        <span v-else class="text-muted-foreground">No Instagram given</span>
                    </li>
                    <li class="flex items-start gap-2.5"><MapPin class="mt-0.5 size-4 text-muted-foreground" /><span :class="r.shopAddress ? '' : 'text-muted-foreground'">{{ r.shopAddress || 'No shop address given' }}</span></li>
                </ul>
            </section>

            <section class="space-y-3">
                <h3 class="text-[13px] font-semibold uppercase tracking-wide text-muted-foreground">Referral</h3>
                <DescriptionList :items="[{ label: 'Referred by', value: r.referredBy }, { label: 'Referrer email', value: r.referredEmail }]">
                    <template #[REFERRER]>
                        <a v-if="r.referredEmail" :href="`mailto:${r.referredEmail}`" class="break-all text-primary hover:underline">{{ r.referredEmail }}</a>
                        <span v-else class="text-muted-foreground">—</span>
                    </template>
                </DescriptionList>
            </section>

            <section class="space-y-3">
                <h3 class="text-[13px] font-semibold uppercase tracking-wide text-muted-foreground">Submission</h3>
                <DescriptionList
                    :items="[
                        { label: 'Submitted', value: fmtDateTime(r.createdAt) },
                        { label: 'Decision', value: r.decidedAt ? fmtDateTime(r.decidedAt) : r.status === 'onboarded' ? 'Account created' : 'Awaiting review' },
                    ]"
                />
            </section>
        </div>

        <template v-if="r" #footer>
            <Button variant="ghost" class="mr-auto text-danger" @click="emit('delete', r)"><Trash2 /> Delete</Button>
            <Button v-if="r.status === 'onboarded' && r.artistId" :to="`/admin/artists/${r.artistId}`"><UserCheck /> View artist</Button>
            <template v-else>
                <Button v-if="r.status !== 'rejected'" variant="outline" @click="emit('reject', r)"><XCircle /> Reject</Button>
                <Button :loading="approving === r.id" loading-text="Approving" @click="emit('approve', r)">
                    <CheckCircle2 /> {{ r.status === 'approved' ? 'Create account' : 'Approve & create account' }}
                </Button>
            </template>
        </template>
    </Sheet>
</template>
