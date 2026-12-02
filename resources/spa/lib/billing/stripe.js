import { api } from '@/lib/api';

/**
 * Stripe.js without the npm package: loads https://js.stripe.com/v3 once (at runtime, only on
 * the pages that link a bank) and runs the Financial Connections bank-login modal.
 * The publishable key comes from our API (config('services.stripe.key'), same as the Blade views).
 */
let loader = null;

function loadStripeJs() {
    if (window.Stripe) return Promise.resolve();
    loader ??= new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = 'https://js.stripe.com/v3/';
        s.async = true;
        s.onload = () => resolve();
        s.onerror = () => {
            loader = null;
            s.remove();
            reject(new Error("Couldn't load Stripe. Check your connection or disable blockers and try again."));
        };
        document.head.appendChild(s);
    });
    return loader;
}

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

/**
 * Open Stripe's bank-login modal and return the linked account
 * ({ id, bankName, last4, accountType, usable }), or null when the user closed it without linking.
 * onStage('starting' | 'linking' | 'confirming') drives the button label.
 */
export async function linkBankWithStripe(onStage) {
    onStage?.('starting');
    const session = await api.post('/billing/fc/session');
    if (!session.publishableKey) throw new Error('Bank linking is not configured on this server. Please contact support.');
    await loadStripeJs();
    const stripe = window.Stripe(session.publishableKey);

    onStage?.('linking');
    const result = await stripe.collectFinancialConnectionsAccounts({ clientSecret: session.clientSecret });
    if (result.error) throw new Error(result.error.message ?? 'Bank linking failed.');

    // Like the Blade page, ask our server (Stripe API) which account was linked; it can take a moment.
    onStage?.('confirming');
    const tries = result.financialConnectionsSession?.accounts?.length ? 15 : 3;
    for (let i = 0; i < tries; i++) {
        const r = await api.post('/billing/fc/status', { sessionId: session.sessionId });
        if (r.linked && r.account) return r.account;
        await sleep(2000);
    }
    if (!result.financialConnectionsSession?.accounts?.length) return null;
    throw new Error('Bank was linked, but its status could not be confirmed. Please try "Link bank account" again.');
}
