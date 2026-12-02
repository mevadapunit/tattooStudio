<script setup>
import { computed, ref } from 'vue';
import { useRoute } from 'vue-router';
import { AlertTriangle, CheckCircle2, Clock3, Lock, Send, Star } from 'lucide-vue-next';
import { format } from 'date-fns';
import { api, isApiError } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { RATING_LABEL, dayDate } from '@/lib/reviews';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Textarea from '@/components/ui/Textarea.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/** Public page from the "How was your tattoo?" email (/review/<token>). No sign-in: the token is the key. */
const props = defineProps({ token: { type: String, required: true } });
const route = useRoute();

const data = ref(null);
const failed = ref(false);
const done = ref(null);
const valid = computed(() => props.token.length >= 20);
const fmtDay = (d) => (dayDate(d) ? format(dayDate(d), 'MMM d, yyyy') : '—');

// A star tapped in the email arrives as ?rating=4 and is picked already.
const initial = Number(route.query.rating);
const rating = ref(Number.isInteger(initial) && initial >= 1 && initial <= 5 ? initial : 0);
const hover = ref(0);
const shown = computed(() => hover.value || rating.value);
const comment = ref('');
const error = ref(null);
const banner = ref(null);
const busy = ref(false);
const stars = ref([]);

async function load() {
    if (!valid.value) return;
    try {
        data.value = await api.get(`/public/reviews/${encodeURIComponent(props.token)}`);
    } catch {
        failed.value = true;
    }
}
load();

function pick(n) {
    rating.value = n;
    error.value = null;
}
function onKey(e) {
    const to = { ArrowRight: rating.value + 1, ArrowUp: rating.value + 1, ArrowLeft: (rating.value || 2) - 1, ArrowDown: (rating.value || 2) - 1, Home: 1, End: 5 }[e.key];
    if (to === undefined) return;
    e.preventDefault();
    const next = Math.min(5, Math.max(1, to));
    pick(next);
    stars.value[next - 1]?.focus();
}

async function submit() {
    banner.value = null;
    if (!rating.value) return (error.value = 'Tap a star');
    if (comment.value.length > 2000) return (error.value = 'Keep it under 2000 characters');
    const artist = data.value.artist.name;
    const ok = await confirmAction({
        title: `Send your review to ${artist}?`,
        description: `${rating.value} star${rating.value > 1 ? 's' : ''} (${RATING_LABEL[rating.value]})${comment.value.trim() ? ' and your comment' : ''}. Only ${artist} sees it, and you can't change it after sending.`,
        confirmLabel: 'Send review',
        tone: 'primary',
    });
    if (!ok) return;
    busy.value = true;
    try {
        const r = await api.post(`/public/reviews/${encodeURIComponent(props.token)}`, { rating: rating.value, comment: comment.value.trim() });
        done.value = r.review;
    } catch (e) {
        banner.value = isApiError(e) ? e.message : 'Something went wrong. Please try again.';
    } finally {
        busy.value = false;
    }
}
const review = computed(() => done.value ?? (data.value?.state === 'submitted' ? data.value.review : null));
</script>

<template>
    <div class="mx-auto w-full max-w-md animate-rise py-2 sm:py-6">
        <div v-if="valid && !data && !failed" class="space-y-4">
            <Skeleton class="h-20 rounded-2xl" />
            <Skeleton class="mx-auto h-8 w-72" />
            <Skeleton class="h-16 rounded-xl" />
            <Skeleton class="h-32 rounded-xl" />
        </div>

        <div v-else-if="failed" class="text-center">
            <div class="mx-auto grid size-16 place-items-center rounded-full bg-warning-soft text-warning"><AlertTriangle class="size-8" /></div>
            <h1 class="mt-5 text-2xl font-semibold tracking-tight">Something went wrong</h1>
            <p class="mt-2 text-sm text-muted-foreground">We couldn't open your review. Please try again in a moment.</p>
        </div>

        <div v-else-if="!data || data.state === 'invalid'" class="text-center">
            <div class="mx-auto grid size-16 place-items-center rounded-full bg-warning-soft text-warning"><AlertTriangle class="size-8" /></div>
            <h1 class="mt-5 text-2xl font-semibold tracking-tight">This review link isn't valid</h1>
            <p class="mt-2 text-sm text-muted-foreground">It may have been replaced by a newer email, or not copied in full. Please open the latest “How was your tattoo?” email and tap the button again.</p>
        </div>

        <template v-else>
            <!-- Thank you (just sent, or already reviewed) -->
            <div v-if="review" class="space-y-6">
                <div class="text-center">
                    <div class="mx-auto grid size-16 place-items-center rounded-full bg-success-soft text-success"><CheckCircle2 class="size-8" /></div>
                    <h1 class="mt-5 text-2xl font-semibold tracking-tight">{{ done ? `Thank you, ${data.firstName}!` : `Thanks, ${data.firstName}! You already reviewed this tattoo` }}</h1>
                    <p class="mt-2 text-sm text-muted-foreground">
                        {{ done ? `${data.artist.name} will see your review. Enjoy your new tattoo!` : `Here's what you sent ${data.artist.name} on ${fmtDay(review.submittedAt)}.` }}
                    </p>
                </div>
            </div>
            <div v-else-if="data.state === 'expired'" class="text-center">
                <div class="mx-auto grid size-16 place-items-center rounded-full bg-muted text-muted-foreground"><Clock3 class="size-8" /></div>
                <h1 class="mt-5 text-2xl font-semibold tracking-tight">This review link has expired</h1>
                <p class="mt-2 text-sm text-muted-foreground">Review links work for 30 days. Thanks for getting tattooed with {{ data.artist.name }}, {{ data.firstName }}!</p>
            </div>

            <form v-if="!review && data.state === 'open'" class="space-y-6" novalidate @submit.prevent="submit">
                <!-- Artist, design and date -->
                <div class="flex items-center gap-3 rounded-2xl border bg-card p-3 text-left">
                    <UserAvatar :name="data.artist.name" :src="data.artist.avatarUrl" class="size-14" />
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ data.artist.name }}</p>
                        <p v-if="data.artist.shopName" class="truncate text-xs text-muted-foreground">{{ data.artist.shopName }}</p>
                        <p class="mt-0.5 truncate text-[13px] text-muted-foreground">{{ data.designName ?? 'Your tattoo' }} · {{ fmtDay(data.date) }}</p>
                    </div>
                </div>
                <div class="text-center">
                    <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">How was your tattoo with {{ data.artist.name }}?</h1>
                    <p class="mt-2 text-sm text-muted-foreground">Hi {{ data.firstName }}! Tap a star to tell {{ data.artist.name }} how it went.</p>
                </div>
                <Alert v-if="banner" tone="danger">{{ banner }}</Alert>
                <div class="text-center">
                    <div class="flex justify-center gap-1 sm:gap-2" role="radiogroup" aria-label="Your rating" :aria-invalid="!!error || undefined" @mouseleave="hover = 0" @keydown="onKey">
                        <button
                            v-for="n in 5"
                            :key="n"
                            :ref="(el) => (stars[n - 1] = el)"
                            type="button"
                            role="radio"
                            :aria-checked="rating === n"
                            :aria-label="`${n} star${n > 1 ? 's' : ''}: ${RATING_LABEL[n]}`"
                            :tabindex="rating ? (rating === n ? 0 : -1) : n === 1 ? 0 : -1"
                            class="grid size-14 place-items-center rounded-xl transition-transform hover:scale-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary active:scale-95 sm:size-16"
                            @mouseenter="hover = n"
                            @click="pick(n)"
                        >
                            <Star :class="['size-11 transition-colors sm:size-12', n <= shown ? 'fill-warning text-warning' : 'text-muted-foreground/35']" :stroke-width="1.5" />
                        </button>
                    </div>
                    <p :class="['mt-1 h-6 text-base font-semibold', error && !shown ? 'text-danger' : shown ? 'text-foreground' : 'text-muted-foreground']" aria-live="polite">
                        {{ shown ? RATING_LABEL[shown] : 'Tap a star' }}
                    </p>
                </div>
                <p v-if="error" class="-mt-4 text-center text-sm font-medium text-danger">{{ error }}</p>
                <div class="space-y-2">
                    <label for="review-comment" class="text-sm font-semibold">Anything you'd like to tell {{ data.artist.name }}? <span class="font-normal text-muted-foreground">(optional)</span></label>
                    <Textarea id="review-comment" v-model="comment" rows="4" :maxlength="2000" placeholder="What did you love? How is it healing?" />
                    <p class="text-right text-xs text-muted-foreground">{{ comment.length }}/2000</p>
                </div>
                <Button type="submit" size="lg" class="w-full" :loading="busy" loading-text="Sending"><Send /> Submit review</Button>
                <p class="flex items-center justify-center gap-1.5 text-center text-xs text-muted-foreground"><Lock class="size-3.5" /> Only {{ data.artist.name }} sees your review. It isn't posted anywhere public.</p>
            </form>

            <!-- Header + stars under the thank-you / expired notices -->
            <div v-if="review || data.state === 'expired'" class="mt-6 space-y-6">
                <div class="flex items-center gap-3 rounded-2xl border bg-card p-3 text-left">
                    <UserAvatar :name="data.artist.name" :src="data.artist.avatarUrl" class="size-14" />
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ data.artist.name }}</p>
                        <p v-if="data.artist.shopName" class="truncate text-xs text-muted-foreground">{{ data.artist.shopName }}</p>
                        <p class="mt-0.5 truncate text-[13px] text-muted-foreground">{{ data.designName ?? 'Your tattoo' }} · {{ fmtDay(data.date) }}</p>
                    </div>
                </div>
                <Card v-if="review">
                    <CardBody class="space-y-3 text-center">
                        <div class="flex justify-center gap-1" role="img" :aria-label="`${review.rating} out of 5 stars`">
                            <Star v-for="n in 5" :key="n" aria-hidden="true" :class="['size-8', n <= review.rating ? 'fill-warning text-warning' : 'text-muted-foreground/30']" :stroke-width="1.5" />
                        </div>
                        <p class="font-semibold">{{ RATING_LABEL[review.rating] }}</p>
                        <p v-if="review.comment" class="whitespace-pre-line text-left text-sm leading-relaxed text-muted-foreground">“{{ review.comment }}”</p>
                    </CardBody>
                </Card>
            </div>
        </template>
    </div>
</template>
