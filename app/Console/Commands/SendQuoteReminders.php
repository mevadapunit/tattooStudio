<?php
// app/Console/Commands/SendQuoteReminders.php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Quote;
use App\Mail\QuoteReminderMail;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SendQuoteReminders extends Command
{
    protected $signature = 'quotes:send-reminders';
    protected $description = 'Send two follow-up reminders for quotes with PriceProposed or DiscountOffered status (2 days and 4 days after creation)';

    public function handle()
    {
        $now = Carbon::now('America/Los_Angeles');
        $twoDaysAgo = $now->copy()->subDays(2);
        $fourDaysAgo = $now->copy()->subDays(4);

        // Get quotes that need first reminder (created 2 days ago, no reminders sent)
        // OR second reminder (created 4 days ago, 1 reminder sent)
        $quotes = Quote::whereIn('status', ['PriceProposed', 'DiscountOffered'])
            ->where(function($query) use ($twoDaysAgo, $fourDaysAgo) {
                $query->where(function($q) use ($twoDaysAgo) {
                    $q->where('created_at', '<=', $twoDaysAgo)
                    ->where('reminder_count', 0);
                })->orWhere(function($q) use ($fourDaysAgo) {
                    $q->where('created_at', '<=', $fourDaysAgo)
                    ->where('reminder_count', 1);
                });
            })
            ->get();

        foreach ($quotes as $quote) {
            $this->sendReminderEmail($quote);
            $quote->increment('reminder_count');
        }

        Log::info('Quote reminder emails sent successfully to ' . $quotes->count() . ' customers');
    }

    private function sendReminderEmail($quote)
    {
        try {
            $emailData = [
                'quote' => $quote,
                'user' => $quote->user,
                'artist' => $quote->artist,
                'bookingUrl' => route('public.customer.book-appointment', $quote->booking_identifier),
            ];

            Mail::send('admin.email.quote_reminder', $emailData, function ($message) use ($quote) {
                $message->to($quote->user->email)
                    ->subject('Quote Reminder: Complete Your Tattoo Booking');
            });

            Log::info('Quote reminder email sent to user ID: ' . $quote->user_id . ' for quote ID: ' . $quote->id);
        } catch (\Exception $e) {
            Log::error('Failed to send quote reminder email to user ID: ' . $quote->user_id . ' for quote ID: ' . $quote->id . '. Error: ' . $e->getMessage());
        }
    }
}
