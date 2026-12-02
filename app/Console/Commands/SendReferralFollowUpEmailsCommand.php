<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Referral;
use App\Models\User;
use App\Mail\ReferralInvitationMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendReferralFollowUpEmailsCommand extends Command
{
    protected $signature = 'referrals:send-followups';
    protected $description = 'Send follow-up emails for pending referrals on Day 2 and Day 4';

    public function handle()
    {
        $now = now('America/Los_Angeles');
        // Get referrals that are still pending and need follow-ups
        $referrals = Referral::where('status', 'Pending')
            ->where('expires_at', '>', $now)
            ->where(function($query) use ($now) {

               // Referrals that are 2 days old and haven't had first follow-up
                $query->where(function($q) use ($now) {
                    $q->where('email_count', 0)
                    ->where('created_at', '<=', $now->copy()->subDays(2));
                })

               // OR referrals that are 4 days old and have had only 1 follow-up
                ->orWhere(function($q) use ($now) {
                    $q->where('email_count', 1)
                    ->where('created_at', '<=', $now->copy()->subDays(4));
                });
            })
            ->with('artist')
            ->get();

        // echo "<pre>";
        // print_r($referrals->toArray());
        // exit;
        // echo "<pre>";print_r($referrals);exit;

        foreach ($referrals as $referral) {
            try {
                $artist = User::find($referral->artist_id);
                if ($artist) {
                    Mail::to($referral->referred_email)
                        ->send(new ReferralInvitationMail($referral, $artist, true));

                    // Increment the email count
                    $referral->increment('email_count');

                    Log::info("Follow-up referral email sent to: " . $referral->referred_email);
                }
            } catch (\Exception $e) {
                Log::error("Failed to send follow-up referral email to " . $referral->referred_email . ": " . $e->getMessage());
            }
        }

        $this->info('Follow-up referral emails sent successfully!');
    }
}