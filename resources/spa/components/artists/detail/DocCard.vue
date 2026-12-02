<script setup>
import { ExternalLink } from 'lucide-vue-next';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DocThumb from '@/components/artists/DocThumb.vue';

/** Licence / BBP document card on the artist detail's Documents tab. */
defineProps({ title: { type: String, required: true }, file: { type: Object, default: null } });
</script>

<template>
    <Card>
        <CardHeader :title="title"><template #actions><slot name="badge" /></template></CardHeader>
        <CardBody>
            <div v-if="file?.missing" class="flex items-center gap-3 rounded-xl border border-dashed border-warning/40 bg-warning-soft/40 p-3">
                <DocThumb :file="file" class="size-16" />
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium text-warning">File missing</span>
                    <span class="block text-xs text-muted-foreground">The saved file can't be found. Ask the artist to upload it again, or upload it from Edit.</span>
                </span>
            </div>
            <a v-else-if="file" :href="file.url" target="_blank" rel="noreferrer" class="group flex w-full items-center gap-3 rounded-xl border p-3 text-left transition-colors hover:bg-muted/40">
                <DocThumb :file="file" class="size-16" />
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium group-hover:text-primary">Open document</span>
                    <span class="block truncate text-xs text-muted-foreground">{{ file.name }}</span>
                </span>
                <ExternalLink class="size-4 text-muted-foreground" />
            </a>
            <div v-else class="rounded-xl border border-dashed p-5 text-center text-sm text-muted-foreground">Not uploaded</div>
        </CardBody>
    </Card>
</template>
