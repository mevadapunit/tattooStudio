<script setup>
import { ref } from 'vue';
import { Pencil, Plus, Tags, Trash2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { fmtDate } from '@/lib/format';
import { EXPENSE_CATEGORIES } from '@/lib/money';
import { useForm } from '@/composables/useForm';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import Modal from '@/components/ui/Modal.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Select from '@/components/ui/Select.vue';

/** Admin › Expenses › Catalog: the items the expense form picks from. */
const emit = defineEmits(['changed']);
const list = useList('/money/expenses/catalog', { sort: 'category', filters: { category: '' } });
const editing = ref(null);
const form = useForm({ description: '', category: '' });
function open(item) {
    editing.value = item ?? 'new';
    form.reset(item ? { description: item.description, category: item.category ?? '' } : { description: '', category: list.state.filters.category || '' });
}
const save = form.submit(async (v) => {
    const r = editing.value === 'new' ? await api.post('/money/expenses/catalog', v) : await api.put(`/money/expenses/catalog/${editing.value.id}`, v);
    toast.success(r.message);
    editing.value = null;
    list.reload();
    emit('changed');
});
async function remove(item) {
    if (!(await confirmAction({ title: `Delete “${item.description}”?`, description: item.usage ? `${item.usage} existing expense${item.usage === 1 ? '' : 's'} keep their description.` : 'It is no longer offered on the expense form.', confirmLabel: 'Delete item', tone: 'danger' }))) return;
    try {
        toast.success((await api.delete(`/money/expenses/catalog/${item.id}`)).message);
        list.reload();
        emit('changed');
    } catch (e) {
        toast.error(e.message);
    }
}
const columns = [
    { key: 'description', label: 'Item', sortKey: 'description', primary: true },
    { key: 'category', label: 'Category', sortKey: 'category' },
    { key: 'usage', label: 'Used by', align: 'right' },
    { key: 'createdAt', label: 'Added', sortKey: 'createdAt', hideOnMobile: true },
];
</script>

<template>
    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search items" />
        <FilterSelect v-model="list.state.filters.category" label="Category" :options="EXPENSE_CATEGORIES" />
        <template #actions><Button size="sm" @click="open(null)"><Plus /> Add item</Button></template>
    </ListToolbar>
    <DataTable :list="list" :columns="columns" clickable @row-click="open">
        <template #cell-description="{ row }"><span class="font-medium">{{ row.description }}</span></template>
        <template #cell-category="{ row }"><Badge tone="neutral">{{ row.categoryLabel }}</Badge></template>
        <template #cell-usage="{ row }"><span class="tabular text-muted-foreground">{{ row.usage }} expense{{ row.usage === 1 ? '' : 's' }}</span></template>
        <template #cell-createdAt="{ row }"><span class="text-muted-foreground">{{ fmtDate(row.createdAt) }}</span></template>
        <template #actions="{ row }">
            <RowMenu :label="`Actions for ${row.description}`">
                <MenuItem :icon="Pencil" @select="open(row)">Edit</MenuItem>
                <MenuItem :icon="Trash2" tone="danger" @select="remove(row)">Delete</MenuItem>
            </RowMenu>
        </template>
        <template #empty><EmptyState :icon="Tags" title="No expense items" body="Add the items artists pick when they log an expense." /></template>
    </DataTable>
    <Modal :open="!!editing" :title="editing === 'new' ? 'Add expense item' : 'Edit expense item'" description="Existing expenses using this item are updated too." @update:open="(v) => !v && (editing = null)">
        <form class="space-y-4 pb-2" novalidate @submit.prevent="save">
            <Field v-slot="{ id, invalid }" label="Description" required :error="form.errors.description"><Input :id="id" v-model="form.values.description" maxlength="150" :invalid="invalid" /></Field>
            <Field v-slot="{ id, invalid }" label="Category" required :error="form.errors.category"><Select :id="id" v-model="form.values.category" :options="EXPENSE_CATEGORIES" placeholder="Choose category" :invalid="invalid" /></Field>
        </form>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="editing = null">Cancel</Button>
            <Button :loading="form.busy" @click="save">Save</Button>
        </template>
    </Modal>
</template>
