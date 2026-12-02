<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ArtistData;
use App\Mail\BbpExpirationReminder;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class SendBbpExpirationReminders extends Command
{
    protected $signature = 'bbp:check-expirations';
    protected $description = 'Send two BBP expiration reminders to artists (15 days before and 1 day before expiration)';

    public function handle()
    {
        $today = Carbon::today();
        $fifteenDaysFromNow = $today->copy()->subDays(15);
        $oneDayFromNow = $today->copy()->subDays();

        // Find artists who need reminders:
        // - 15 days before expiration and no reminders sent yet
        // - 1 day before expiration and 1 reminder already sent
        $artistsToRemind = ArtistData::with('user')
            ->whereNotNull('bbp_expiration')
            ->where(function($query) use ($fifteenDaysFromNow, $oneDayFromNow) {
                $query->where(function($q) use ($fifteenDaysFromNow) {
                    $q->whereDate('bbp_expiration', $fifteenDaysFromNow)
                    ->where('bbp_reminder_count', 0);
                })->orWhere(function($q) use ($oneDayFromNow) {
                    $q->whereDate('bbp_expiration', $oneDayFromNow)
                    ->where('bbp_reminder_count', 1);
                });
            })
            ->get();

        $count = 0;
        foreach ($artistsToRemind as $artistData) {
            if ($artistData->user && $artistData->user->email) {
                try {
                    Mail::to($artistData->user->email)
                        ->send(new BbpExpirationReminder($artistData));

                    $artistData->increment('bbp_reminder_count');
                    $count++;
                    $this->info("Sent BBP expiration reminder to: {$artistData->user->email}");
                } catch (\Exception $e) {
                    $this->error("Failed to send to {$artistData->user->email}: " . $e->getMessage());
                }
            }
        }

        $this->info("Sent {$count} BBP expiration reminders.");
        return 0;
    }
}