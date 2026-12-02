<?php

namespace App\Console\Commands;

use App\Models\Referral;
use App\Models\User;
use App\Mail\ReferralInvitationMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class ExpireReferralsCommand extends Command
{
    protected $signature = 'referrals:expire';
    protected $description = 'Automatically mark pending referrals as Expired after 5 days';

    public function handle()
    {
        $now = now('America/Los_Angeles');
        $expiredReferrals = Referral::where('status', 'Pending')
            ->where('expires_at', '<=', $now)
            ->get();

        foreach ($expiredReferrals as $referral) {
            $referral->status = 'Expired';
            $referral->save();

            // Find NEXT pending referral for the same email+phone (FIFO)
            $nextReferral = Referral::where('referred_email', $referral->referred_email)
                ->where('referred_phone', $referral->referred_phone)
                ->where('status', 'Pending')
                ->where('created_at', '>', $referral->created_at)
                ->orderBy('created_at', 'asc')
                ->first();

            if ($nextReferral) {
                $this->processNextReferral($nextReferral);
            }
        }

        $this->info('Expired referrals updated and queue advanced successfully!');
    }

    protected function processNextReferral(Referral $nextReferral)
    {
        $referringArtist = User::find($nextReferral->artist_id);
        if ($referringArtist) {
            try {
                Mail::to($nextReferral->referred_email)
                    ->send(new ReferralInvitationMail($nextReferral, $referringArtist, true));
                $nextReferral->increment('email_count');
            } catch (\Exception $e) {
                Log::error("Failed to send follow-up referral invitation: " . $e->getMessage());
            }
        }
    }
}