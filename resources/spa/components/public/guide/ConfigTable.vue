<script setup>
import Code from './Code.vue';
</script>

<template>
    <!-- Laravel's "Config value / Where to get it" table; stacks into label + text on phones. -->
    <div class="overflow-hidden rounded-xl border" role="table" aria-label="Config values">
        <div class="hidden grid-cols-[minmax(0,16rem)_minmax(0,1fr)] gap-4 border-b bg-muted/60 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-muted-foreground sm:grid" role="row">
            <span role="columnheader">Config value</span>
            <span role="columnheader">Where to get it</span>
        </div>
        <div class="divide-y text-sm">
            <div class="grid gap-1 px-4 py-3 sm:grid-cols-[minmax(0,16rem)_minmax(0,1fr)] sm:gap-4" role="row">
                <span role="cell"><Code>FACEBOOK APP ID</Code></span>
                <span role="cell" class="text-muted-foreground">
                    <a href="https://developers.facebook.com" target="_blank" rel="noopener noreferrer" class="font-medium text-primary hover:underline">Meta for Developers</a>
                    → your app → <b>App Settings → Basic</b> → copy <b>App ID</b>.
                </span>
            </div>
            <div class="grid gap-1 px-4 py-3 sm:grid-cols-[minmax(0,16rem)_minmax(0,1fr)] sm:gap-4" role="row">
                <span role="cell"><Code>FACEBOOK APP SECRET</Code></span>
                <span role="cell" class="text-muted-foreground">Same page (<b>App Settings → Basic</b>) → <b>App Secret</b> → click <b>Show</b> and confirm if asked.</span>
            </div>
            <div class="grid gap-1 px-4 py-3 sm:grid-cols-[minmax(0,16rem)_minmax(0,1fr)] sm:gap-4" role="row">
                <span role="cell"><Code>FACEBOOK PAGE ID</Code></span>
                <span role="cell" class="text-muted-foreground">Facebook Page URL <Code>asset_id</Code>, or <b>Meta Business Suite</b> (Stop 4).</span>
            </div>
            <div class="grid gap-1 px-4 py-3 sm:grid-cols-[minmax(0,16rem)_minmax(0,1fr)] sm:gap-4" role="row">
                <span role="cell"><Code>FACEBOOK PAGE NAME</Code></span>
                <span role="cell" class="text-muted-foreground">Your Page’s public name — the Page where the token was generated.</span>
            </div>
            <div class="grid gap-1 px-4 py-3 sm:grid-cols-[minmax(0,16rem)_minmax(0,1fr)] sm:gap-4" role="row">
                <span role="cell"><Code>INSTAGRAM BUSINESS ACCOUNT ID</Code></span>
                <span role="cell" class="text-muted-foreground">From the <Code>?fields=instagram_business_account</Code> response (Stop 8).</span>
            </div>
            <div class="grid gap-1 px-4 py-3 sm:grid-cols-[minmax(0,16rem)_minmax(0,1fr)] sm:gap-4" role="row">
                <span role="cell"><Code>INSTAGRAM USERNAME</Code></span>
                <span role="cell" class="text-muted-foreground">From the same API response, or the Instagram app profile.</span>
            </div>
            <div class="grid gap-1 px-4 py-3 sm:grid-cols-[minmax(0,16rem)_minmax(0,1fr)] sm:gap-4" role="row">
                <span role="cell"><Code>ACCESS TOKEN</Code></span>
                <span role="cell" class="text-muted-foreground">Generated in the Graph API Explorer (Stop 7) — copy the long token.</span>
            </div>
        </div>
    </div>
</template>
