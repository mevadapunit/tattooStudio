<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        //-----Existing Cron (Previous Development)-----//
        //Process and update subscription-related records
        /*$schedule->command('app:subscription-cron')
            ->dailyAt('00:10') // Runs every day at 12 AM
            ->before(function () {
                Log::info('Subscription cron job started at ' . now('America/Los_Angeles'));
            })
            ->after(function () {
                Log::info('Subscription cron job finished at ' . now('America/Los_Angeles'));
            });
        */
        //NewDevelopment : Process daily subscription expenses- expense creation with duplicate prevention, proper categorization,
        $schedule->command('app:subscription-cron-expense')
            ->dailyAt('00:10') // Runs every day at 12 AM
            ->before(function () {
                Log::info('Subscription cron job started at ' . now('America/Los_Angeles'));
            })
            ->after(function () {
                Log::info('Subscription cron job finished at ' . now('America/Los_Angeles'));
            });
        //Process ACH subscriptions due today - creates new entries and marks old as inactive
        $schedule->command('subscriptions:renew-ach')
            ->dailyAt('00:10')
            ->withoutOverlapping();

        //-----New Cron Jobs Implemented-----//
        //Send one-time reminder emails for appointments scheduled for tomorrow
        //$schedule->command('appointments:send-reminders')->dailyAt('08:00');
        $schedule->command('appointments:send-reminders')->dailyAt('5:30');
        //Send two follow-up reminders for quotes with PriceProposed or DiscountOffered status (2 days and 4 days after creation)
        $schedule->command('quotes:send-reminders')->at('08:00');
        //$schedule->command('quotes:send-reminders')->cron('0 8 */2 * *');

        //Send informed consent and medical history links 2 hours before confirmed or rescheduled appointments
        $schedule->command('appointment:send-informed-consent')->hourly();

        // Automatically marks pending referrals as Expired after 5 days. Runs daily at 12:00 AM.
        $schedule->command('referrals:expire')->dailyAt('00:00');

        //Run at 9 AM -Send follow-up emails for pending referrals on Day 2 and Day 4
        $schedule->command('referrals:send-followups')->dailyAt('09:00');

        //Send two BBP expiration reminders to artists (15 days before and 1 day before expiration)
        $schedule->command('bbp:check-expirations')->dailyAt('08:00');

        //Runs ONCE  at 12:05 AM -Send travel-live notification emails to artists when their travel destinations become visible
        $schedule->command('travel:send-notifications')->dailyAt('00:05');

        // Run daily at 9:00 AM to check expirations of2 days before process renewals
        $schedule->command('subscriptions:process')->dailyAt('09:00');

        //$schedule->command('app:process-ach-payments')->monthly();

         $schedule->command('subscriptions:send-retry-reminders')
        ->hourly()
        ->withoutOverlapping();



    }


    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
