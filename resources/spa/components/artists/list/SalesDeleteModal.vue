<script setup>
import { computed, ref, watch } from 'vue';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { cn } from '@/lib/utils';
import { useForm } from '@/composables/useForm';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Modal from '@/components/ui/Modal.vue';
import Select from '@/components/ui/Select.vue';

/** Delete a sales user with "reassign their artists" or "keep them (admin-managed)" (tattoome-next SalesDeleteModal). */
const sales = defineModel('sales', { type: Object, default: null }); // { id, name, artistCount }
const emit = defineEmits(['deleted']);
const form = useForm({ mode: 'keep', toSalesId: '' });
const options = ref(null);
const others = computed(() => (options.value ?? []).filter((o) => o.id !== sales.value?.id));
const n = computed(() => sales.value?.artistCount ?? 0);

watch(sales, async (s) => {
    if (!s) return;
    form.reset({ mode: 'keep', toSalesId: '' });
    try {
        options.value = options.value ?? (await api.get('/sales/options'));
    } catch {
        options.value = [];
    }
    form.values.mode = n.value > 0 && others.value.length ? 'reassign' : 'keep';
});

const save = form.submit(async (v) => {
    if (v.mode === 'reassign' && !v.toSalesId) return (form.errors.toSalesId = 'Choose who takes over these artists');
    const res = await api.post(`/sales/${sales.value.id}/delete`, { mode: v.mode, toSalesId: v.mode === 'reassign' ? Number(v.toSalesId) : null });
    toast.success(res.message);
    sales.value = null;
    emit('deleted');
});
const close = () => !form.busy && (sales.value = null);
const choiceClass = (value, disabled) =>
    cn('flex cursor-pointer gap-3 rounded-xl border p-3.5 transition-colors', form.values.mode === value ? 'border-primary bg-primary-soft/40 ring-1 ring-primary/30' : 'hover:bg-muted/50', disabled && 'pointer-events-none opacity-50');
</script>

<template>
    <Modal :open="Boolean(sales)" :title="`Delete ${sales?.name ?? 'sales user'}?`" description="They'll be signed out and can no longer log in." @update:open="(v) => !v && close()">
        <form method="post" class="space-y-3" novalidate @submit.prevent="save">
            <p class="text-sm">{{ n === 0 ? "They haven't onboarded any artists." : `They manage ${n} artist${n === 1 ? '' : 's'}. What should happen to them and their customers?` }}</p>
            <label :class="choiceClass('reassign', !others.length)">
                <input v-model="form.values.mode" type="radio" value="reassign" class="mt-1 accent-[var(--primary)]" :disabled="!others.length" />
                <span class="min-w-0">
                    <span class="block text-sm font-medium">Reassign{{ n ? ` their ${n} artist${n === 1 ? '' : 's'}` : '' }} to another sales user</span>
                    <span class="mt-0.5 block text-[13px] text-muted-foreground">{{ others.length ? 'The new rep sees them in My artists.' : 'No other active sales users to reassign to.' }}</span>
                </span>
            </label>
            <Field v-if="form.values.mode === 'reassign'" v-slot="{ id, invalid }" label="New sales rep" required :error="form.errors.toSalesId">
                <Select
                    :id="id"
                    v-model="form.values.toSalesId"
                    :invalid="invalid"
                    :options="others.map((o) => ({ value: String(o.id), label: o.name, hint: o.email }))"
                    :placeholder="options ? 'Choose a sales user' : 'Loading…'"
                />
            </Field>
            <label :class="choiceClass('keep', false)">
                <input v-model="form.values.mode" type="radio" value="keep" class="mt-1 accent-[var(--primary)]" />
                <span class="min-w-0">
                    <span class="block text-sm font-medium">Keep artists (managed by admins)</span>
                    <span class="mt-0.5 block text-[13px] text-muted-foreground">Artists stay active; the report shows “Admin” as their sales rep.</span>
                </span>
            </label>
            <button type="submit" class="hidden" />
        </form>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="close">Cancel</Button>
            <Button variant="danger" :loading="form.busy" loading-text="Deleting" @click="save">Delete sales user</Button>
        </template>
    </Modal>
</template>
