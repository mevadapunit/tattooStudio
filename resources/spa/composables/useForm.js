import { reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import { isApiError } from '@/lib/api';

/**
 * Form values + per-field errors + submit state.
 *
 *   const form = useForm({ name: '', email: '' });
 *   const save = form.submit(async (values) => { await api.post('/x', values); toast.success('Saved'); });
 *   <form @submit.prevent="save"> … <Field :error="form.errors.name"> … <Button :loading="form.busy">
 *
 * A 422 from Laravel fills form.errors (snake_case and camelCase keys both work) and toasts the
 * first message when no field shows it. Other errors toast their message. Throwing inside your
 * handler keeps the form open.
 */
export function useForm(initial) {
    const values = reactive(structuredClone(initial));
    const errors = reactive({});
    const busy = ref(false);

    const clearErrors = () => Object.keys(errors).forEach((k) => delete errors[k]);
    const reset = (next = initial) => {
        clearErrors();
        Object.keys(values).forEach((k) => delete values[k]);
        Object.assign(values, structuredClone(next));
    };

    function applyError(e) {
        if (isApiError(e) && Object.keys(e.fields).length) {
            let shown = false;
            for (const [k, msg] of Object.entries(e.fields)) {
                const camel = k.replace(/_(\w)/g, (_, c) => c.toUpperCase()).replace(/\.(\d+)$/, '');
                errors[camel] = msg;
                errors[k] = msg;
                if (camel in values || k in values) shown = true;
            }
            if (!shown) toast.error(e.message);
        } else if (!(isApiError(e) && e.code === 'REDIRECT')) {
            toast.error(isApiError(e) ? e.message : 'Something went wrong. Please try again.');
        }
    }

    const submit = (handler) => async () => {
        if (busy.value) return;
        clearErrors();
        busy.value = true;
        try {
            return await handler(values);
        } catch (e) {
            applyError(e);
        } finally {
            busy.value = false;
        }
    };

    return reactive({ values, errors, busy, submit, reset, clearErrors, applyError });
}
