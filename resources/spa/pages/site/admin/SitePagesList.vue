<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { AppWindow, ExternalLink, Eye, EyeOff, FileText, Globe, Lock, PanelsTopLeft, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtAgo, fmtDateTime } from '@/lib/format';
import { toast } from '@/lib/toast';
import { useList } from '@/composables/useList';
import { forgetSitePages } from '@/lib/site/store';
import { SEO_LIMITS, sitePathProblem, slugifyPath } from '@/lib/site/editor-model';
import DataTable from '@/components/data/DataTable.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Modal from '@/components/ui/Modal.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import Tooltip from '@/components/ui/Tooltip.vue';

// Admin › Site pages (components/admin/site-pages/list.tsx): every public page of the website, with search,
// filters and quick actions.
const router = useRouter();
const list = useList('/site/admin/pages', { sort: 'path', filters: { kind: 'all', status: 'all' } });
const counts = ref({});
const loadCounts = () => api.get('/site/admin/pages/counts').then((c) => (counts.value = c)).catch(() => {});
onMounted(loadCounts);
const refresh = () => {
    list.reload();
    loadCounts();
    forgetSitePages();
};
const f = computed(() => list.state.filters);
const filtered = computed(() => !!list.state.q || f.value.kind !== 'all' || f.value.status !== 'all');
const edit = (r) => `/admin/site-pages/${r.id}`;
const origin = window.location.origin;
const columns = [
    { key: 'title', label: 'Page', sortKey: 'title', primary: true },
    { key: 'kind', label: 'Type', hideOnMobile: true },
    { key: 'status', label: 'Status' },
    { key: 'seo', label: 'SEO', hideOnMobile: true },
    { key: 'blocks', label: 'Blocks', align: 'right', hideOnMobile: true },
    { key: 'updatedAt', label: 'Updated', sortKey: 'updatedAt', class: 'whitespace-nowrap' },
];

/** Quick SEO health for the list (the editor shows the full check). */
function seoHealth(r) {
    const title = r.seoTitle || `${r.title} · TattooMe`;
    const d = r.seoDescription ?? '';
    if (r.noindex) return { tone: 'warning', label: 'Hidden from search engines' };
    if (!d) return { tone: 'danger', label: 'No search description' };
    const issues = [title.length > SEO_LIMITS.titleMax && 'title too long', title.length < SEO_LIMITS.titleMin && 'title short', d.length > SEO_LIMITS.descMax && 'description too long', d.length < SEO_LIMITS.descMin && 'description short'].filter(Boolean);
    return issues.length ? { tone: 'warning', label: issues.join(', ') } : { tone: 'success', label: 'Title and description look good' };
}

async function setStatus(r, status) {
    const publish = status === 'PUBLISHED';
    const ok = await confirmAction({
        title: publish ? `Publish “${r.title}”?` : `Hide “${r.title}”?`,
        description: publish ? `It goes live at /${r.path}.` : `Visitors to /${r.path} will see “page not found” until you publish it again.`,
        confirmLabel: publish ? 'Publish' : 'Hide page',
        tone: publish ? 'primary' : 'danger',
    });
    if (!ok) return;
    try {
        const res = await api.post(`/site/admin/pages/${r.id}/status`, { status });
        toast.success(res.message);
        refresh();
    } catch (e) {
        toast.error(e.message);
    }
}
async function remove(r) {
    const ok = await confirmAction({ title: `Delete “${r.title}”?`, description: `/${r.path} stops working and its earlier versions are deleted too. To take it offline for a while, hide it instead.`, confirmLabel: 'Delete page', tone: 'danger' });
    if (!ok) return;
    try {
        const res = await api.delete(`/site/admin/pages/${r.id}`);
        toast.success(res.message);
        refresh();
    } catch (e) {
        toast.error(e.message);
    }
}
const resetFilters = () => {
    list.state.q = '';
    list.state.filters.kind = 'all';
    list.state.filters.status = 'all';
};

// ── New page dialog ──
const creating = ref(false);
const title = ref('');
const path = ref('');
const touched = ref(false);
const copyFrom = ref('');
const busy = ref(false);
const err = ref({});
const templates = ref([]);
watch(creating, async (v) => {
    if (!v) return;
    title.value = path.value = copyFrom.value = '';
    touched.value = false;
    err.value = {};
    try {
        templates.value = (await api.get('/site/admin/pages', { kind: 'CONTENT', pageSize: 100, sort: 'title' })).data;
    } catch {
        templates.value = [];
    }
});
const slug = computed(() => (touched.value ? path.value : slugifyPath(title.value)));
const problem = computed(() => (slug.value ? sitePathProblem(slug.value) : null));
async function create() {
    busy.value = true;
    err.value = {};
    try {
        const r = await api.post('/site/admin/pages', { title: title.value.trim(), path: slug.value, ...(copyFrom.value ? { copyFromId: Number(copyFrom.value) } : {}) });
        toast.success(r.message);
        creating.value = false;
        router.push(`/admin/site-pages/${r.id}`);
    } catch (e) {
        err.value = Object.keys(e.fields ?? {}).length ? e.fields : { _: e.message };
        if (e.meta?.fields) err.value = { ...e.meta.fields };
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div>
        <PageHeader title="Site pages" description="Every public page of the website. Edit text, images, layout, banner and SEO, with a live desktop / tablet / phone preview.">
            <template #actions>
                <Button variant="outline" to="/admin/site-pages/header-footer"><PanelsTopLeft /> Header &amp; footer</Button>
                <Button @click="creating = true"><Plus /> New page</Button>
            </template>
        </PageHeader>
        <ListToolbar>
            <SearchBox v-model="list.state.q" placeholder="Search name, address, search title" />
            <Segmented
                v-model="list.state.filters.kind"
                label="Type"
                :options="[
                    { value: 'all', label: 'All', count: counts.all },
                    { value: 'CONTENT', label: 'Content', count: counts.CONTENT },
                    { value: 'APP', label: 'App pages', count: counts.APP },
                ]"
            />
            <Segmented
                v-model="list.state.filters.status"
                label="Status"
                :options="[
                    { value: 'all', label: 'Any status' },
                    { value: 'PUBLISHED', label: 'Published', count: counts.PUBLISHED },
                    { value: 'HIDDEN', label: 'Hidden', count: counts.HIDDEN },
                ]"
            />
        </ListToolbar>
        <DataTable :list="list" :columns="columns" :row-to="edit">
            <template #cell-title="{ row }">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground"><AppWindow v-if="row.kind === 'APP'" class="size-4" /><FileText v-else class="size-4" /></span>
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ row.title }}</p>
                        <p class="flex items-center gap-1 truncate font-mono text-xs text-muted-foreground">
                            /{{ row.path }}<Lock v-if="row.lockedPath" class="size-3 shrink-0" aria-label="Fixed address" />
                        </p>
                    </div>
                </div>
            </template>
            <template #cell-kind="{ row }"><Badge :tone="row.kind === 'APP' ? 'info' : 'neutral'">{{ row.kind === 'APP' ? 'App page' : 'Content' }}</Badge></template>
            <template #cell-status="{ row }">
                <Badge :tone="row.status === 'PUBLISHED' ? 'success' : 'warning'" dot>{{ row.status === 'PUBLISHED' ? 'Published' : 'Hidden' }}</Badge>
            </template>
            <template #cell-seo="{ row }">
                <Tooltip :content="seoHealth(row).label">
                    <span class="inline-flex items-center gap-1.5 text-xs text-muted-foreground">
                        <span :class="`size-2.5 rounded-full ${seoHealth(row).tone === 'success' ? 'bg-success' : seoHealth(row).tone === 'warning' ? 'bg-warning' : 'bg-danger'}`" />
                        {{ seoHealth(row).tone === 'success' ? 'Good' : seoHealth(row).tone === 'warning' ? 'Check' : 'Missing' }}
                    </span>
                </Tooltip>
            </template>
            <template #cell-blocks="{ row }"><span class="tabular text-muted-foreground">{{ row.kind === 'APP' ? '—' : row.blockCount }}</span></template>
            <template #cell-updatedAt="{ row }">
                <Tooltip :content="fmtDateTime(row.updatedAt)">
                    <span class="text-muted-foreground">{{ fmtAgo(row.updatedAt) }}<span v-if="row.updatedBy" class="hidden xl:inline"> · {{ row.updatedBy }}</span></span>
                </Tooltip>
            </template>
            <template #actions="{ row }">
                <div class="flex items-center justify-end gap-0.5">
                    <Tooltip content="Edit"><Button variant="ghost" size="icon-sm" :aria-label="`Edit ${row.title}`" :to="edit(row)"><Pencil /></Button></Tooltip>
                    <Tooltip content="Open on the website"><Button variant="ghost" size="icon-sm" :aria-label="`Open ${row.title}`" :href="`/${row.path}`" target="_blank" rel="noopener noreferrer"><ExternalLink /></Button></Tooltip>
                    <Tooltip v-if="row.kind === 'CONTENT'" :content="row.status === 'PUBLISHED' ? 'Hide' : 'Publish'">
                        <Button variant="ghost" size="icon-sm" :aria-label="row.status === 'PUBLISHED' ? `Hide ${row.title}` : `Publish ${row.title}`" @click="setStatus(row, row.status === 'PUBLISHED' ? 'HIDDEN' : 'PUBLISHED')">
                            <EyeOff v-if="row.status === 'PUBLISHED'" /><Eye v-else />
                        </Button>
                    </Tooltip>
                    <Tooltip v-if="row.kind === 'CONTENT' && !row.lockedPath" content="Delete">
                        <Button variant="ghost" size="icon-sm" :aria-label="`Delete ${row.title}`" class="text-muted-foreground hover:text-danger" @click="remove(row)"><Trash2 /></Button>
                    </Tooltip>
                </div>
            </template>
            <template #empty>
                <EmptyState :icon="Globe" :title="filtered ? 'No pages match these filters' : 'No pages yet'" :body="filtered ? 'Try clearing the search or filters.' : 'Run “php artisan db:seed --class=SitePagesSeeder” to load the website\'s pages, or create one.'">
                    <template v-if="filtered" #action><Button variant="outline" size="sm" @click="resetFilters">Clear filters</Button></template>
                </EmptyState>
            </template>
        </DataTable>

        <Modal v-model:open="creating" title="New page" description="It starts hidden: publish it from the editor when it's ready.">
            <div class="space-y-4">
                <Field v-slot="{ id }" label="Page name" required :error="err.title">
                    <Input :id="id" v-model="title" maxlength="200" placeholder="Japanese Tattoos" autofocus />
                </Field>
                <Field v-slot="{ id }" label="Address" required :error="err.path ?? problem ?? null" :hint="slug ? `${origin}/${slug}` : null">
                    <Input
                        :id="id"
                        :model-value="slug"
                        maxlength="120"
                        class="font-mono text-sm"
                        @update:model-value="(touched = true), (path = $event.toLowerCase().replace(/\s+/g, '-'))"
                        @blur="touched && (path = slugifyPath(path))"
                    >
                        <template #leading><span class="text-muted-foreground">/</span></template>
                    </Input>
                </Field>
                <Field v-slot="{ id }" label="Start from" hint="Copies the blocks, banner and SEO of an existing page.">
                    <NativeSelect :id="id" v-model="copyFrom">
                        <option value="">Blank page</option>
                        <option v-for="t in templates" :key="t.id" :value="String(t.id)">{{ t.title }} (/{{ t.path }})</option>
                    </NativeSelect>
                </Field>
                <p v-if="err._" class="text-sm text-danger">{{ err._ }}</p>
            </div>
            <template #footer>
                <Button variant="outline" @click="creating = false">Cancel</Button>
                <Button :disabled="busy || !title.trim() || !!problem || !slug" :loading="busy" @click="create"><Plus /> Create page</Button>
            </template>
        </Modal>
    </div>
</template>
