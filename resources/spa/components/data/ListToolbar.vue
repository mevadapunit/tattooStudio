<!-- Filters row above a table: search, segmented tabs and filter pills on the left; actions on the right. -->
<template>
    <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2"><slot /></div>
        <div v-if="$slots.actions" class="flex shrink-0 items-center gap-2"><slot name="actions" /></div>
    </div>
</template>
