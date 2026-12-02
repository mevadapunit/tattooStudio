<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\Exceptions\MoneyFailure;
use App\Models\ArtistData;
use App\Models\User;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;

/**
 * Card payments for artists through Stripe Connect (Express accounts): the artist connects their
 * own Stripe account on Stripe's hosted page; money goes straight to their bank. Keys come from
 * config('services.stripe.secret'); without them the section says card payments are off.
 */
final class CardPayments
{
    private const OFF = "Card payments aren't available on this server yet. Ask TattooMe support to switch them on.";

    public function __construct(private readonly LoggerInterface $log) {}

    public function available(): bool
    {
        return (string) config('services.stripe.secret') !== '';
    }

    /** @return array{available: bool, connected: bool, ready: bool, needsInfo: bool} */
    public function status(int $artistId): array
    {
        $d = ArtistData::query()->where('artist_id', $artistId)->first(['id', 'stripe_account_id', 'stripe_charges_enabled']);
        $account = $d?->stripe_account_id;
        if (! $this->available()) {
            return ['available' => false, 'connected' => (bool) $account, 'ready' => false, 'needsInfo' => false];
        }
        if (! $account) {
            return ['available' => true, 'connected' => false, 'ready' => false, 'needsInfo' => false];
        }
        try {
            $acct = $this->stripe()->accounts->retrieve($account);
        } catch (\Throwable $e) {
            $this->log->warning('Money: Stripe account check failed - '.$e->getMessage());
            throw MoneyFailure::badRequest("Couldn't check your Stripe account.");
        }
        $ready = (bool) $acct->charges_enabled;
        if ($ready !== (bool) $d->stripe_charges_enabled) {
            ArtistData::query()->whereKey($d->id)->update(['stripe_charges_enabled' => $ready]);
        }

        return ['available' => true, 'connected' => true, 'ready' => $ready, 'needsInfo' => ! $ready || count($acct->requirements->currently_due ?? []) > 0];
    }

    /** Stripe-hosted onboarding link (creates the Express account the first time). */
    public function onboardingUrl(int $artistId, string $returnPath): string
    {
        if (! $this->available()) {
            throw MoneyFailure::badRequest(self::OFF);
        }
        $user = User::query()->findOrFail($artistId);
        $d = ArtistData::query()->where('artist_id', $artistId)->first() ?? throw MoneyFailure::badRequest('Finish your artist profile first.');
        try {
            $account = $d->stripe_account_id;
            if (! $account) {
                $acct = $this->stripe()->accounts->create([
                    'type' => 'express',
                    'country' => 'US',
                    'email' => $user->email,
                    'capabilities' => ['card_payments' => ['requested' => true], 'transfers' => ['requested' => true]],
                    'business_profile' => array_filter(['name' => $d->shop_name ?: $user->name, 'product_description' => 'Tattoo services', 'mcc' => '7299', 'url' => $d->shop_website ?: null]),
                    'metadata' => ['user_id' => (string) $user->id],
                ], ['idempotency_key' => "connect_artist_{$user->id}"]);
                $account = $acct->id;
                ArtistData::query()->whereKey($d->id)->update(['stripe_account_id' => $account, 'stripe_charges_enabled' => (bool) $acct->charges_enabled]);
            }
            $back = url($returnPath);
            $sep = str_contains($back, '?') ? '&' : '?';

            return $this->stripe()->accountLinks->create(['account' => $account, 'type' => 'account_onboarding', 'refresh_url' => "{$back}{$sep}stripe=retry", 'return_url' => "{$back}{$sep}stripe=done"])->url;
        } catch (MoneyFailure $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->log->warning('Money: Stripe onboarding failed - '.$e->getMessage());
            if (preg_match('/signed up for Connect/i', $e->getMessage())) {
                throw MoneyFailure::badRequest("Card payments aren't switched on for TattooMe yet (Stripe Connect isn't set up). Please ask TattooMe support.");
            }
            throw MoneyFailure::badRequest("Couldn't open Stripe.");
        }
    }

    /** One-time sign-in link to the artist's Stripe Express dashboard (payouts, refunds). */
    public function dashboardUrl(int $artistId): string
    {
        if (! $this->available()) {
            throw MoneyFailure::badRequest(self::OFF);
        }
        $account = ArtistData::query()->where('artist_id', $artistId)->value('stripe_account_id') ?? throw MoneyFailure::badRequest('Connect Stripe first.');
        try {
            return $this->stripe()->accounts->createLoginLink($account)->url;
        } catch (\Throwable $e) {
            $this->log->warning('Money: Stripe dashboard link failed - '.$e->getMessage());
            throw MoneyFailure::badRequest("Couldn't open your Stripe dashboard.");
        }
    }

    private function stripe(): StripeClient
    {
        return new StripeClient((string) config('services.stripe.secret'));
    }
}
