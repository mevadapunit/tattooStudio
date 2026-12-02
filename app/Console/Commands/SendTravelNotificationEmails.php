<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\TravelDestination;
use App\Mail\TravelAnnouncementMail;
use App\Mail\TravelLiveNotificationMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class SendTravelNotificationEmails extends Command
{
    protected $signature = 'travel:send-notifications';
    protected $description = 'Send travel-live notification emails to artists when their travel destinations become visible';

    public function handle()
    {
        $today = now('America/Los_Angeles')->toDateString();

        // Only process records where cron hasn't sent email yet
        $travels = TravelDestination::with('artist')
            ->where('show_on_profile', true)
            // ->where('send_email', true)
            ->where('cron_send_email', false)
            ->whereDate('show_on_date', $today)
            ->get();

        foreach ($travels as $travel) {
            $artist = $travel->artist;

            /*// --- Send to Customers ---
            if ($travel->send_email) {
                $customers = User::where('type', 'Customer')
                    ->whereHas('conversions', function($q) use ($artist) {
                        $q->where('artist_id', $artist->id);
                    })
                    ->get();

                foreach ($customers as $customer) {
                    Mail::to($customer->email)->send(
                        new TravelAnnouncementMail($travel, $artist, $customer)
                    );
                }
            }*/

            // --- Send to Artist ---
            Mail::to($artist->email)->send(
                new TravelLiveNotificationMail($artist, $travel)
            );

            // --- Mark as sent ---
            $travel->update(['cron_send_email' => true]);

            $this->info("Processed: {$travel->destination_name} (Artist: {$artist->name})");
        }

        $this->info("Processed {$travels->count()} travel destinations");
    }
}