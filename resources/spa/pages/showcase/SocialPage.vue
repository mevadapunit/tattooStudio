<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { BookOpen, ExternalLink, Images, KeyRound } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import { useRequest } from '@/composables/useRequest';
import PageHeader from '@/components/data/PageHeader.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardFooter from '@/components/ui/CardFooter.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import LoadError from '@/components/ui/LoadError.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Textarea from '@/components/ui/Textarea.vue';
import BrandIcon from '@/components/showcase/BrandIcon.vue';
import PlanGate from '@/components/showcase/PlanGate.vue';
import { isPlanError } from '@/lib/showcase/options';

/** Meta/Social Media: the artist's Facebook Page + Instagram credentials and their latest post results. */
const router = useRouter();
const guideUrl = router.resolve('/app-setup-guide').href;

const blank = { appId: '', appSecret: '', facebookPageId: '', facebookPageName: '', instagramAccountId: '', instagramUsername: '', accessToken: '' };
const form = useForm(blank);
const req = useRequest(async () => {
    const s = await api.get('/showcase/social');
    fill(s);
    return s;
});
const s = computed(() => req.data.value);

function fill(d) {
    form.reset({ ...blank, appId: d.appId, facebookPageId: d.facebookPageId, facebookPageName: d.facebookPageName, instagramAccountId: d.instagramAccountId, instagramUsername: d.instagramUsername });
}

const save = form.submit(async (v) => {
    const r = await api.put('/showcase/social', v);
    req.data.value = r;
    fill(r);
    toast.success(r.referralActivated ? `${r.message} Your referral is now linked.` : r.message);
});

const platforms = computed(() =>
    s.value
        ? [
              { key: 'facebook', name: 'Facebook page', ok: s.value.hasFacebook, detail: s.value.facebookPageName || s.value.facebookPageId || 'Not set up' },
              { key: 'instagram', name: 'Instagram', ok: s.value.hasInstagram, detail: s.value.instagramUsername ? `@${s.value.instagramUsername.replace(/^@/, '')}` : 'Not set up' },
          ]
        : [],
);
const statusTone = { posted: 'success', failed: 'danger' };
</script>

<template>
    <div class="mx-auto max-w-4xl">
        <PageHeader title="Meta/Social Media" description="Connect your Facebook Page and Instagram Business account to post artworks straight from TattooMe." />

        <PlanGate v-if="isPlanError(req.error.value)" title="Meta posting" :message="req.error.value.message" />
        <div v-else-if="req.error.value" class="card"><LoadError :error="req.error.value" @retry="req.reload()" /></div>
        <div v-else-if="req.loading.value && !s" class="grid gap-4 md:grid-cols-2">
            <Skeleton class="h-24 rounded-xl" />
            <Skeleton class="h-24 rounded-xl" />
            <Skeleton class="h-80 rounded-xl md:col-span-2" />
        </div>
        <div v-else-if="s" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div v-for="(p, i) in platforms" :key="p.key" class="card stagger flex items-start gap-3 p-4" :style="{ '--i': i }">
                    <span :class="['grid size-10 shrink-0 place-items-center rounded-xl', p.ok ? 'bg-primary-soft text-primary' : 'bg-muted text-muted-foreground']"><BrandIcon :name="p.key" class="size-5" /></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-semibold">{{ p.name }}</p>
                            <Badge :tone="p.ok ? 'success' : 'neutral'" dot>{{ p.ok ? 'Ready to post' : 'Not connected' }}</Badge>
                        </div>
                        <p class="truncate text-[13px] text-muted-foreground">{{ p.detail }}</p>
                    </div>
                </div>
            </div>

            <Card>
                <CardHeader title="Social media post credentials" description="Secrets are never shown again once saved. Leave App Secret or Access Token blank to keep the saved one.">
                    <template #actions>
                        <Button variant="soft" size="sm" :href="guideUrl" target="_blank" rel="noopener"><BookOpen /> Setup guide <ExternalLink /></Button>
                    </template>
                </CardHeader>
                <CardBody>
                    <form id="social-form" novalidate class="space-y-6" @submit.prevent="save">
                        <fieldset class="grid gap-4 sm:grid-cols-2">
                            <legend class="mb-3 text-[13px] font-semibold uppercase tracking-wide text-muted-foreground">Meta app</legend>
                            <Field label="Facebook App ID" required :error="form.errors.appId">
                                <template #default="{ id, invalid }"><Input :id="id" v-model="form.values.appId" :invalid="invalid" maxlength="255" class="tabular" autocomplete="off" /></template>
                            </Field>
                            <Field label="Facebook App Secret" :required="!s.hasAppSecret" :error="form.errors.appSecret" :hint="s.hasAppSecret ? 'Saved. Type a new one to replace it.' : null">
                                <template #default="{ id, invalid }"><PasswordInput :id="id" v-model="form.values.appSecret" :invalid="invalid" maxlength="255" :placeholder="s.hasAppSecret ? '••••••••••••' : ''" autocomplete="off" /></template>
                            </Field>
                        </fieldset>
                        <fieldset class="grid gap-4 sm:grid-cols-2">
                            <legend class="mb-3 text-[13px] font-semibold uppercase tracking-wide text-muted-foreground">Facebook page</legend>
                            <Field label="Facebook Page ID" required :error="form.errors.facebookPageId">
                                <template #default="{ id, invalid }"><Input :id="id" v-model="form.values.facebookPageId" :invalid="invalid" maxlength="255" class="tabular" autocomplete="off" /></template>
                            </Field>
                            <Field label="Facebook Page name" required :error="form.errors.facebookPageName">
                                <template #default="{ id, invalid }"><Input :id="id" v-model="form.values.facebookPageName" :invalid="invalid" maxlength="255" autocomplete="off" /></template>
                            </Field>
                        </fieldset>
                        <fieldset class="grid gap-4 sm:grid-cols-2">
                            <legend class="mb-3 text-[13px] font-semibold uppercase tracking-wide text-muted-foreground">Instagram</legend>
                            <Field label="Instagram Business Account ID" required :error="form.errors.instagramAccountId">
                                <template #default="{ id, invalid }"><Input :id="id" v-model="form.values.instagramAccountId" :invalid="invalid" maxlength="255" class="tabular" autocomplete="off" /></template>
                            </Field>
                            <Field label="Instagram username" required :error="form.errors.instagramUsername">
                                <template #default="{ id, invalid }"><Input :id="id" v-model="form.values.instagramUsername" :invalid="invalid" maxlength="255" autocomplete="off" /></template>
                            </Field>
                        </fieldset>
                        <Field
                            label="Access token"
                            :required="!s.hasAccessToken"
                            :error="form.errors.accessToken"
                            :hint="s.hasAccessToken ? `Saved token ${s.accessTokenPreview ?? ''}${s.tokenExpiresAt ? ` · expires ${fmtDate(s.tokenExpiresAt)}` : ''}. Paste a new one to replace it.` : null"
                        >
                            <template #default="{ id, invalid }">
                                <Textarea :id="id" v-model="form.values.accessToken" :invalid="invalid" :maxlength="5000" rows="3" class="min-h-20 font-mono text-xs" :placeholder="s.hasAccessToken ? 'Leave blank to keep the saved token' : 'EAAG…'" autocomplete="off" spellcheck="false" />
                            </template>
                        </Field>
                    </form>
                </CardBody>
                <CardFooter>
                    <Button type="submit" form="social-form" :loading="form.busy" loading-text="Updating"><KeyRound /> Save credentials</Button>
                </CardFooter>
            </Card>

            <Card>
                <CardHeader title="Recent posts" description="Your latest artworks sent to Facebook or Instagram.">
                    <template #actions><Button variant="outline" size="sm" to="/studio/artworks"><Images /> All artworks</Button></template>
                </CardHeader>
                <p v-if="!s.recentPosts.length" class="px-5 py-8 text-center text-[13px] text-muted-foreground">Nothing posted yet. Turn on Instagram or Facebook when you upload an artwork.</p>
                <ul v-else class="divide-y">
                    <li v-for="(p, i) in s.recentPosts" :key="p.id" class="stagger flex items-start gap-3 px-5 py-3" :style="{ '--i': i }">
                        <img v-if="p.imageUrl" :src="p.imageUrl" alt="" loading="lazy" class="size-11 shrink-0 rounded-lg border bg-muted object-cover" />
                        <span v-else class="grid size-11 shrink-0 place-items-center rounded-lg border bg-muted text-muted-foreground"><Images class="size-4" /></span>
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <p class="truncate text-sm font-medium">{{ p.title }}</p>
                                <span class="text-xs text-muted-foreground">{{ fmtDate(p.createdAt) }}</span>
                            </div>
                            <div class="flex flex-wrap gap-1">
                                <template v-for="k in ['facebook', 'instagram']" :key="k">
                                    <Badge v-if="statusTone[p[k].status]" :tone="statusTone[p[k].status]">
                                        <BrandIcon :name="k" class="size-3" /> {{ p[k].status === 'posted' ? 'Posted' : 'Failed' }}
                                    </Badge>
                                </template>
                            </div>
                            <p v-for="k in ['facebook', 'instagram'].filter((k) => p[k].error)" :key="k" class="break-words text-xs text-danger">
                                {{ k === 'facebook' ? 'Facebook' : 'Instagram' }}: {{ p[k].error }}
                            </p>
                        </div>
                    </li>
                </ul>
            </Card>
        </div>
    </div>
</template>
