<script setup>
import { computed, watch } from 'vue';
import { Mail } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth';
import { isoDay } from '@/lib/format';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import DateInput from '@/components/ui/DateInput.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import Sheet from '@/components/ui/Sheet.vue';
import SwitchRow from '@/components/ui/SwitchRow.vue';
import Textarea from '@/components/ui/Textarea.vue';

/** Add / edit a travel destination. Same fields and rules as the Blade create / edit forms. */
const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ row: { type: Object, default: null }, artists: { type: Array, default: () => [] } });
const emit = defineEmits(['saved']);

const manager = computed(() => auth.user?.role !== 'ARTIST');
const today = isoDay(new Date());
const empty = {
    artistId: '',
    destinationName: '',
    address: '',
    addressLine2: '',
    city: '',
    state: '',
    country: 'United States',
    zipCode: '',
    description: '',
    startDate: '',
    endDate: '',
    showOnProfile: false,
    showOnDate: '',
    sendEmail: false,
};
const form = useForm(empty);

watch(open, (v) => {
    if (!v) return;
    const r = props.row;
    form.reset(
        r
            ? {
                  artistId: String(r.artistId),
                  destinationName: r.destinationName ?? '',
                  address: r.address ?? '',
                  addressLine2: r.addressLine2 ?? '',
                  city: r.city ?? '',
                  state: r.state ?? '',
                  country: r.country || 'United States',
                  zipCode: r.zipCode ?? '',
                  description: r.description ?? '',
                  startDate: r.startDate ?? '',
                  endDate: r.endDate ?? '',
                  showOnProfile: Boolean(r.showOnProfile),
                  showOnDate: r.showOnDate ?? '',
                  sendEmail: false,
              }
            : { ...empty, artistId: manager.value ? (props.artists.length === 1 ? String(props.artists[0].id) : '') : String(auth.user?.id ?? '') },
    );
});
watch(() => form.values.startDate, (s) => {
    if (s && form.values.endDate && form.values.endDate < s) form.values.endDate = s;
});

const save = form.submit(async (v) => {
    const body = {
        artist_id: v.artistId,
        destination_name: v.destinationName,
        address: v.address,
        address_line_2: v.addressLine2,
        city: v.city,
        state: v.state,
        country: v.country,
        zip_code: v.zipCode,
        description: v.description,
        start_date: v.startDate,
        end_date: v.endDate,
        show_on_profile: v.showOnProfile,
        show_on_date: v.showOnProfile ? v.showOnDate : null,
        send_email: v.sendEmail,
    };
    const res = props.row ? await api.put(`/content/travel/${props.row.id}`, body) : await api.post('/content/travel', body);
    toast.success(res.message);
    emit('saved');
    open.value = false;
});
const err = form.errors;
</script>

<template>
    <Sheet
        v-model:open="open"
        wide
        :title="row ? `Edit ${row.destinationName}` : 'Add travel'"
        :description="row && manager && row.artist ? `For ${row.artist.name}` : 'A guest spot, convention or trip customers can find you at.'"
    >
        <form class="space-y-6" novalidate @submit.prevent="save">
            <Field v-if="manager" v-slot="p" label="Artist" required :error="err.artistId">
                <NativeSelect :id="p.id" v-model="form.values.artistId" :invalid="p.invalid" placeholder="Select artist" :options="artists.map((a) => ({ value: String(a.id), label: a.name }))" />
            </Field>

            <section class="space-y-4">
                <Field v-slot="p" label="Destination name" required :error="err.destinationName">
                    <Input :id="p.id" v-model="form.values.destinationName" :invalid="p.invalid" maxlength="255" placeholder="e.g. Golden State Tattoo Expo" />
                </Field>
                <Field v-slot="p" label="Address" required :error="err.address">
                    <Input :id="p.id" v-model="form.values.address" :invalid="p.invalid" autocomplete="street-address" placeholder="Street address" />
                </Field>
                <Field v-slot="p" label="Address line 2" :error="err.addressLine2">
                    <Input :id="p.id" v-model="form.values.addressLine2" :invalid="p.invalid" placeholder="Premises, apartment no., booth…" />
                </Field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Field v-slot="p" label="City" required :error="err.city">
                        <Input :id="p.id" v-model="form.values.city" :invalid="p.invalid" autocomplete="address-level2" />
                    </Field>
                    <Field v-slot="p" label="State" required :error="err.state">
                        <Input :id="p.id" v-model="form.values.state" :invalid="p.invalid" autocomplete="address-level1" />
                    </Field>
                    <Field v-slot="p" label="Zip code" required :error="err.zipCode">
                        <Input :id="p.id" v-model="form.values.zipCode" :invalid="p.invalid" autocomplete="postal-code" class="tabular" />
                    </Field>
                    <Field v-slot="p" label="Country" required :error="err.country">
                        <Input :id="p.id" v-model="form.values.country" :invalid="p.invalid" autocomplete="country-name" />
                    </Field>
                </div>
            </section>

            <div class="grid gap-4 sm:grid-cols-2">
                <Field v-slot="p" label="From date" required :error="err.startDate">
                    <DateInput :id="p.id" v-model="form.values.startDate" :invalid="p.invalid" :min="row ? undefined : today" />
                </Field>
                <Field v-slot="p" label="To date" required :error="err.endDate">
                    <DateInput :id="p.id" v-model="form.values.endDate" :invalid="p.invalid" :min="form.values.startDate || (row ? undefined : today)" />
                </Field>
            </div>

            <Field v-slot="p" label="Description" :error="err.description">
                <Textarea :id="p.id" v-model="form.values.description" :invalid="p.invalid" rows="3" placeholder="Booking details, walk-in hours, flash available…" />
            </Field>

            <section class="divide-y rounded-xl border px-4">
                <div>
                    <SwitchRow v-model="form.values.showOnProfile" title="Add travel banner to profile page" description="Shows on the public artist page from the date you choose until the trip ends." />
                    <div v-if="form.values.showOnProfile" class="animate-fade-in pb-4">
                        <Field v-slot="p" label="Show on artist page / email broadcast" required :error="err.showOnDate">
                            <DateInput :id="p.id" v-model="form.values.showOnDate" :invalid="p.invalid" :min="today" :max="form.values.endDate || undefined" class="sm:max-w-56" />
                        </Field>
                    </div>
                </div>
                <div>
                    <SwitchRow v-model="form.values.sendEmail" :title="manager ? 'Send email to all the artist’s customers' : 'Send email to all my customers'" :description="`Sends a guest-spot announcement with a booking link ${row ? 'when you save these changes' : 'right after saving'}.`" />
                    <Alert v-if="form.values.sendEmail" tone="info" class="mb-4">
                        Every customer {{ manager ? 'of this artist' : "you've worked with" }} gets one email.
                        <template v-if="row?.sendEmail"> An announcement was already sent for this trip.</template>
                    </Alert>
                </div>
            </section>
            <button type="submit" class="hidden" />
        </form>
        <template #footer>
            <Button variant="outline" :disabled="form.busy" @click="open = false">Cancel</Button>
            <Button :loading="form.busy" :loading-text="form.values.sendEmail ? 'Saving & sending' : 'Saving'" @click="save">
                <Mail v-if="form.values.sendEmail" />
                {{ row ? 'Save changes' : form.values.sendEmail ? 'Save & announce' : 'Add travel' }}
            </Button>
        </template>
    </Sheet>
</template>
