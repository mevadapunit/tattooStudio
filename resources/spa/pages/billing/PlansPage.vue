<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { ArrowDown, ArrowUp, Eye, EyeOff, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import LoadError from '@/components/ui/LoadError.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import Modal from '@/components/ui/Modal.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Select from '@/components/ui/Select.vue';
import Switch from '@/components/ui/Switch.vue';
import Tabs from '@/components/ui/Tabs.vue';
import Textarea from '@/components/ui/Textarea.vue';
import FeatureMatrix from '@/components/billing/FeatureMatrix.vue';
import PricingGrid from '@/components/billing/PricingGrid.vue';
import { FEATURE_SECTIONS, LIMITED_PLAN_ID } from '@/components/billing/billing';

/** Admin › Plans & features: plan cards + comparison, matrix editor, feature CRUD and order. */
const route = useRoute();
const showHidden = ref(false);
const search = ref('');
const data = ref(null);
const loading = ref(true);
const error = ref(null);
async function load() {
    error.value = null;
    try {
        data.value = await api.get('/billing/admin/plans', { inactive: showHidden.value ? '1' : undefined });
    } catch (e) {
        error.value = e;
    } finally {
        loading.value = false;
    }
}
onMounted(load);
watch(showHidden, load);

const tab = ref(route.query.tab === 'features' ? 'features' : 'plans');
const plans = computed(() => (data.value?.plans ?? []).filter((p) => !search.value || p.name.toLowerCase().includes(search.value.toLowerCase())));
const featureTotal = computed(() => data.value?.sections.reduce((n, s) => n + s.features.length, 0));

// ── Matrix cell toggle (optimistic, after confirming) ──
const pending = reactive(new Set());
async function toggle(f, planId, next) {
    const plan = data.value?.plans.find((p) => p.id === planId)?.name ?? 'this plan';
    const ok = await confirmAction(
        next
            ? { title: `Add “${f.name}” to ${plan}?`, description: 'The feature shows as included on the artist pricing page right away.', confirmLabel: 'Add feature' }
            : { title: `Remove “${f.name}” from ${plan}?`, description: 'The feature stops showing as included on the artist pricing page right away.', confirmLabel: 'Remove feature', tone: 'danger' },
    );
    if (!ok) return;
    const key = `${f.id}:${planId}`;
    const before = f.values[planId];
    f.values[planId] = next;
    pending.add(key);
    try {
        const r = await api.post('/billing/admin/features/toggle', { planId, featureId: f.id, isEnabled: next });
        toast.success(r.message);
    } catch (e) {
        f.values[planId] = before;
        toast.error(e.message);
    } finally {
        pending.delete(key);
    }
}

// ── Reorder / hide ──
const reordering = ref(false);
async function move(s, index, dir) {
    const list = [...s.features];
    const j = index + dir;
    if (j < 0 || j >= list.length) return;
    const ok = await confirmAction({ title: `Move “${list[index].name}” ${dir < 0 ? 'up' : 'down'}?`, description: `It swaps places with “${list[j].name}” on the artist pricing page.`, confirmLabel: dir < 0 ? 'Move up' : 'Move down' });
    if (!ok) return;
    [list[index], list[j]] = [list[j], list[index]];
    reordering.value = true;
    try {
        await api.post('/billing/admin/features/reorder', { items: list.map((f, i) => ({ id: f.id, sortOrder: i + 1, sectionOrder: f.sectionOrder })) });
        await load();
    } catch (e) {
        toast.error(e.message);
    } finally {
        reordering.value = false;
    }
}
async function toggleActive(f, section) {
    const ok = await confirmAction(
        f.isActive
            ? { title: `Hide “${f.name}” from pricing?`, description: 'Artists no longer see this feature on the pricing page. You can show it again any time.', confirmLabel: 'Hide' }
            : { title: `Show “${f.name}” on pricing?`, description: 'Artists see this feature on the pricing page again.', confirmLabel: 'Show' },
    );
    if (!ok) return;
    try {
        const r = await api.put(`/billing/admin/features/${f.id}`, { section, name: f.name, note: f.note, sortOrder: f.sortOrder, sectionOrder: f.sectionOrder, isActive: !f.isActive });
        toast.success(r.message);
        load();
    } catch (e) {
        toast.error(e.message);
    }
}
async function removeFeature(f) {
    const ok = await confirmAction({ title: `Delete “${f.name}”?`, description: "It's removed from every plan and the pricing page. Tip: hide it instead if you might need it again.", confirmLabel: 'Delete feature', tone: 'danger' });
    if (!ok) return;
    try {
        const r = await api.delete(`/billing/admin/features/${f.id}`);
        toast.success(r.message);
        load();
    } catch (e) {
        toast.error(e.message);
    }
}
async function removePlan(p) {
    const ok = await confirmAction({
        title: `Delete ${p.name}?`,
        description: p.subscriptions ? `${p.subscriptions} subscription rows use this plan, so it can't be deleted. Rename it instead.` : "The plan disappears from the pricing page. This can't be undone.",
        confirmLabel: 'Delete plan',
        tone: 'danger',
    });
    if (!ok) return;
    try {
        const r = await api.delete(`/billing/admin/plans/${p.id}`);
        toast.success(r.message);
        load();
    } catch (e) {
        toast.error(e.message);
    }
}

// ── Plan form ──
const planEditing = ref(null); // plan | 'new' | null
const planOpen = computed({ get: () => Boolean(planEditing.value), set: (v) => !v && !planForm.busy && (planEditing.value = null) });
const editingPlan = computed(() => (planEditing.value && planEditing.value !== 'new' ? planEditing.value : null));
const planForm = useForm({ name: '', price: '0', description: '' });
function openPlan(p) {
    planForm.reset(p === 'new' ? { name: '', price: '0', description: '' } : { name: p.name, price: String(p.price), description: p.description ?? '' });
    planEditing.value = p;
}
const savePlan = planForm.submit(async (v) => {
    const r = editingPlan.value ? await api.put(`/billing/admin/plans/${editingPlan.value.id}`, v) : await api.post('/billing/admin/plans', v);
    toast.success(r.message);
    planEditing.value = null;
    load();
});
onMounted(() => {
    if (route.query.new === '1') openPlan('new');
});

// ── Feature form ──
const featureState = ref(null); // { feature, section } | null
const featureOpen = computed({ get: () => Boolean(featureState.value), set: (v) => !v && !featureForm.busy && (featureState.value = null) });
const featureForm = useForm({ section: 'USAGE', name: '', note: '', sortOrder: '0', sectionOrder: '0' });
const sectionPosition = (s) => FEATURE_SECTIONS.indexOf(s) + 1;
const sectionOptions = computed(() => [...new Set([...FEATURE_SECTIONS, ...(data.value?.sections ?? []).map((s) => s.section)])].map((s) => ({ value: s, label: s.charAt(0) + s.slice(1).toLowerCase() })));
function openFeature(feature = null, section = null) {
    if (feature) {
        featureForm.reset({ section: section ?? 'USAGE', name: feature.name, note: feature.note ?? '', sortOrder: String(feature.sortOrder), sectionOrder: String(feature.sectionOrder) });
    } else {
        const sec = data.value?.sections[0]?.section ?? 'USAGE';
        const count = data.value?.sections.find((s) => s.section === sec)?.features.length ?? 0;
        featureForm.reset({ section: sec, name: '', note: '', sortOrder: String(count + 1), sectionOrder: String(sectionPosition(sec)) });
    }
    featureState.value = { feature };
}
watch(
    () => featureForm.values.section,
    (sec) => {
        if (featureState.value && !featureState.value.feature) featureForm.values.sectionOrder = String(sectionPosition(sec));
    },
);
const saveFeature = featureForm.submit(async (v) => {
    const f = featureState.value.feature;
    const r = f ? await api.put(`/billing/admin/features/${f.id}`, { ...v, isActive: f.isActive }) : await api.post('/billing/admin/features', v);
    toast.success(r.message);
    featureState.value = null;
    load();
});
</script>

<template>
    <PageHeader title="Plans &amp; features" description="The plan catalog artists see, and what each plan includes.">
        <template #actions>
            <Button @click="openPlan('new')"><Plus /> New plan</Button>
        </template>
    </PageHeader>

    <div v-if="error" class="card"><LoadError :error="error" @retry="load" /></div>
    <Tabs
        v-else
        v-model="tab"
        :tabs="[
            { value: 'plans', label: 'Plans', count: data?.plans.length },
            { value: 'features', label: 'Feature matrix', count: featureTotal },
        ]"
    >
        <template #plans>
            <div class="space-y-6">
                <ListToolbar>
                    <SearchBox v-model="search" placeholder="Search plans" />
                </ListToolbar>
                <PricingGrid :plans="plans" :sections="data?.sections ?? []" :loading="loading" :max-features="5">
                    <template #action="{ plan }">
                        <div class="flex gap-2">
                            <Button variant="outline" class="flex-1" @click="openPlan(plan)"><Pencil /> Edit</Button>
                            <Button variant="ghost" size="icon" :aria-label="`Delete ${plan.name}`" :disabled="plan.id === LIMITED_PLAN_ID" @click="removePlan(plan)"><Trash2 /></Button>
                        </div>
                    </template>
                    <template #footer="{ plan }">
                        <p class="mt-3 text-center text-xs text-muted-foreground">
                            Plan #{{ plan.id }} · {{ plan.subscriptions.toLocaleString() }} subscription row{{ plan.subscriptions === 1 ? '' : 's' }} · {{ plan.featureCount }} features
                        </p>
                    </template>
                </PricingGrid>
                <Alert v-if="data && !plans.length" tone="info">No plans match “{{ search }}”.</Alert>
                <div class="space-y-3">
                    <h2 class="text-[15px] font-semibold">Features provided</h2>
                    <FeatureMatrix :plans="data?.plans ?? []" :sections="data?.sections ?? []" :loading="loading" />
                </div>
            </div>
        </template>

        <template #features>
            <div class="space-y-4">
                <ListToolbar>
                    <label class="flex items-center gap-2 text-[13px] text-muted-foreground"><Switch v-model="showHidden" /> Show hidden features</label>
                    <template #actions>
                        <Button size="sm" @click="openFeature()"><Plus /> Add feature</Button>
                    </template>
                </ListToolbar>
                <p class="text-[13px] text-muted-foreground">Click a cell to include or remove a feature from a plan. Once you confirm, the change appears on the artist pricing page.</p>
                <FeatureMatrix :plans="data?.plans ?? []" :sections="data?.sections ?? []" :loading="loading" editable :pending="pending" @toggle="toggle">
                    <template #row-actions="{ feature: f, section: s, index: i }">
                        <div class="flex items-center justify-end gap-0.5 opacity-60 transition-opacity group-hover/row:opacity-100">
                            <Button variant="ghost" size="icon-xs" aria-label="Move up" :disabled="i === 0 || reordering" @click="move(s, i, -1)"><ArrowUp /></Button>
                            <Button variant="ghost" size="icon-xs" aria-label="Move down" :disabled="i === s.features.length - 1 || reordering" @click="move(s, i, 1)"><ArrowDown /></Button>
                            <RowMenu :label="`Actions for ${f.name}`">
                                <MenuItem :icon="Pencil" @select="openFeature(f, s.section)">Edit</MenuItem>
                                <MenuItem :icon="f.isActive ? EyeOff : Eye" @select="toggleActive(f, s.section)">{{ f.isActive ? 'Hide from pricing' : 'Show on pricing' }}</MenuItem>
                                <MenuSeparator />
                                <MenuItem :icon="Trash2" tone="danger" @select="removeFeature(f)">Delete</MenuItem>
                            </RowMenu>
                        </div>
                    </template>
                </FeatureMatrix>
            </div>
        </template>
    </Tabs>

    <Modal
        v-model:open="planOpen"
        :title="editingPlan ? `Edit ${editingPlan.name}` : 'New plan'"
        :description="editingPlan ? 'Price changes apply to new subscriptions; existing ones keep their price until they renew.' : 'Plans are billed monthly by ACH.'"
    >
        <form class="space-y-4" novalidate @submit.prevent="savePlan">
            <Field v-slot="f" label="Name" :error="planForm.errors.name" required>
                <Input :id="f.id" v-model="planForm.values.name" :invalid="f.invalid" maxlength="120" autofocus />
            </Field>
            <Field v-slot="f" label="Monthly price (USD)" :error="planForm.errors.price" required :hint="editingPlan?.id === LIMITED_PLAN_ID ? 'The free plan stays at $0.' : null">
                <Input :id="f.id" v-model="planForm.values.price" :invalid="f.invalid" type="number" step="0.01" min="0" max="100000" inputmode="decimal" :disabled="editingPlan?.id === LIMITED_PLAN_ID">
                    <template #leading><span class="text-sm">$</span></template>
                </Input>
            </Field>
            <Field v-slot="f" label="Description" :error="planForm.errors.description">
                <Textarea :id="f.id" v-model="planForm.values.description" :invalid="f.invalid" rows="3" maxlength="2000" />
            </Field>
        </form>
        <template #footer>
            <Button variant="outline" :disabled="planForm.busy" @click="planOpen = false">Cancel</Button>
            <Button :loading="planForm.busy" loading-text="Saving" @click="savePlan">{{ editingPlan ? 'Save plan' : 'Create plan' }}</Button>
        </template>
    </Modal>

    <Modal v-model:open="featureOpen" :title="featureState?.feature ? 'Edit feature' : 'Add feature'" :description="featureState?.feature ? null : 'New features start disabled for every plan — toggle them in the matrix.'">
        <form class="space-y-4" novalidate @submit.prevent="saveFeature">
            <Field v-slot="f" label="Section" :error="featureForm.errors.section" required>
                <Select :id="f.id" v-model="featureForm.values.section" :invalid="f.invalid" :options="sectionOptions" />
            </Field>
            <Field v-slot="f" label="Feature name" :error="featureForm.errors.name" required>
                <Input :id="f.id" v-model="featureForm.values.name" :invalid="f.invalid" maxlength="255" />
            </Field>
            <Field v-slot="f" label="Note" hint='Shown next to the name, e.g. "After 6 payments".' :error="featureForm.errors.note">
                <Input :id="f.id" v-model="featureForm.values.note" :invalid="f.invalid" maxlength="500" />
            </Field>
            <div class="grid grid-cols-2 gap-4">
                <Field v-slot="f" label="Order in section" :error="featureForm.errors.sortOrder">
                    <Input :id="f.id" v-model="featureForm.values.sortOrder" :invalid="f.invalid" type="number" min="0" max="10000" step="1" />
                </Field>
                <Field v-slot="f" label="Section order" :error="featureForm.errors.sectionOrder">
                    <Input :id="f.id" v-model="featureForm.values.sectionOrder" :invalid="f.invalid" type="number" min="0" max="1000" step="1" />
                </Field>
            </div>
            <Badge v-if="featureState?.feature && !featureState.feature.isActive" tone="warning">Hidden from the pricing page</Badge>
        </form>
        <template #footer>
            <Button variant="outline" :disabled="featureForm.busy" @click="featureOpen = false">Cancel</Button>
            <Button :loading="featureForm.busy" loading-text="Saving" @click="saveFeature">{{ featureState?.feature ? 'Save feature' : 'Add feature' }}</Button>
        </template>
    </Modal>
</template>
