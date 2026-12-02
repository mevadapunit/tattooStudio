<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SubscriptionFailureLog;
use App\Models\User;
use App\Mail\PaymentReminderMail;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class SendAchRetryReminders extends Command
{
    protected $signature = 'subscriptions:send-retry-reminders';
    protected $description = 'Send a reminder email 24h after an ACH failure if the customer has not manually retried yet';

    public function handle()
    {
        $this->info('Checking for pending ACH failures needing a 24h reminder...');

        $cutoff = Carbon::now('America/Los_Angeles')->subHours(24);

        $logs = SubscriptionFailureLog::where('status', 'Pending')
            ->where('retry_allowed', true)
            ->whereNull('reminder_sent_at')
            ->where('created_at', '<=', $cutoff)
            ->get();

        $this->info("Found {$logs->count()} logs needing a reminder.");

        $sentCount = 0;
        $failCount = 0;

        foreach ($logs as $failureLog) {
            try {
                $user = User::find($failureLog->user_id);

                if (!$user || !$user->email) {
                    \Log::warning("Reminder skipped: user/email missing for failure log #{$failureLog->id}");
                    continue;
                }

                Mail::to($user->email)->send(new PaymentReminderMail($user, $failureLog));

                $failureLog->update([
                    'reminder_sent_at' => Carbon::now('America/Los_Angeles'),
                ]);

                \Log::info("24h reminder sent to {$user->email} for failure log #{$failureLog->id}");
                $sentCount++;

            } catch (\Exception $e) {
                \Log::error("Failed to send 24h reminder for failure log #{$failureLog->id}: " . $e->getMessage());
                $failCount++;
            }
        }

        $this->info("Reminders: {$sentCount} sent, {$failCount} failed.");
        return 0;
    }
}