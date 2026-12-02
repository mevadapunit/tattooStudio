<script setup>
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';

defineProps({ error: { type: Object, default: null } });
</script>

<template>
    <div class="card">
        <EmptyState
            :title="error?.status === 404 ? 'Appointment not found' : 'Couldn\'t load this appointment'"
            :body="error?.status === 404 ? 'It may belong to another account. Make sure you\'re signed in with the email the booking was made with.' : 'Please try again.'"
        >
            <template #action><Button variant="outline" to="/account/appointments">My appointments</Button></template>
        </EmptyState>
    </div>
</template>
