<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ProcessAchPayments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:process-ach-payments';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */

    public function handle()
    {
        $subscriptions = Subscription::whereIn('status', ['Active', 'Renew','Paid'])
            ->where('subscription_date', '<=', now('America/Los_Angeles'))
            ->get();

        foreach ($subscriptions as $subscription) {
            $this->processAchPayment($subscription->id);
        }
    }
    public function processAchPayment($subscriptionId)
    {
        $subscription = Subscription::findOrFail($subscriptionId);
        $stripe = new StripeService();

        // Create PaymentIntent for ACH payment
        $paymentIntent = $stripe->createPaymentIntent(
            $subscription->stripe_customer_id,
            $subscription->ach_payment_method_id, // You need to store this in your DB
            $subscription->subscription_plan
        );

        // Update subscription status
        $subscription->update(['status' => 'Paid']);

        return redirect()->back()->with('success', 'ACH payment initiated!');
    }
}
