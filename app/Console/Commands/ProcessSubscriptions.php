<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Referral;
use App\Services\StripeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class ProcessSubscriptions extends Command
{
    protected $signature = 'subscriptions:process';
    protected $description = 'Send reminder emails 2 days before plan expiry for eligible active ACH subscriptions scheduled for automatic renewal.';

    public function handle()
    {
        $stripe = new StripeService();
        $today = Carbon::now('America/Los_Angeles');

        // 1️⃣ Send notifications for subscriptions expiring in 2 days
        $this->sendExpirationNotifications($today);

        // // 2️⃣ Process automatic renewals for expired subscriptions
        // $this->processAutomaticRenewals($today, $stripe);

        $this->info("Subscription processing completed successfully!");
        return 0;
    }

    protected function sendExpirationNotifications($today)
    {
        $expiringIn2Days = $today->copy()->timezone('America/Los_Angeles')->addDays(2)->toDateString();
        //echo "<pre>";print_r($expiringIn2Days);exit;
        $subscriptions = Subscription::where('is_plan_active', 1)
            ->where('future_payments_stopped', false)
            ->whereIn('status', ['Paid', 'Active', 'Renew'])
            ->whereDate('expires_at', $expiringIn2Days)
            ->with('user')
            ->get();

        $this->info("Found {$subscriptions->count()} subscriptions expiring in 2 days.");

        foreach ($subscriptions as $subscription) {
            try {
                $this->sendExpirationEmail($subscription);
                $this->info("Sent expiration notice to user #{$subscription->user_id}");
            } catch (\Exception $e) {
                $this->error("Failed to send notice to user #{$subscription->user_id}: {$e->getMessage()}");
                Log::error("Expiration notice failed: {$e->getMessage()}");
            }
        }
    }
    protected function sendExpirationEmail($subscription)
    {
        $user = $subscription->user;
        if (!$user || !$user->email) {
            throw new \Exception("User or email not found");
        }

        $expirationDate = Carbon::parse($subscription->expires_at)->format('M d, Y');
        $planName = $subscription->plan_name;
        $amount = $subscription->subscription_plan;

        // Find fresh/available referral credit
        $referral = Referral::where('artist_id', $user->id)
            ->where('status', 'Credit')
            ->where('credit', '>', 0)
            // ->where('expires_at', '>', now())
            ->orderBy('created_at', 'asc') // Use oldest first
            ->first();

        $referralCreditApplied = 0;
        $remainingAmount = $amount;
        $referralId = null;

        if ($referral) {
            $availableCredit = min($referral->credit, 25); // Max $25 at a time
            $referralCreditApplied = min($availableCredit, $amount);
            $remainingAmount = $amount - $referralCreditApplied;
            $referralId = $referral->id;
        }

        Mail::send('emails.subscription_expiring', [
            'user' => $user,
            'subscription' => $subscription,
            'expirationDate' => $expirationDate,
            'planName' => $planName,
            'amount' => '$' . number_format($amount, 2),
            'referralCreditApplied' => '$' . number_format($referralCreditApplied, 2),
            'remainingAmount' => '$' . number_format($remainingAmount, 2),
            'hasReferralCredit' => $referralCreditApplied > 0,
            'referralId' => $referralId
        ], function ($mail) use ($user, $planName) {
            $mail->to($user->email);
            $mail->subject("Your {$planName} Subscription Expires in 2 Days");
        });
    }

}