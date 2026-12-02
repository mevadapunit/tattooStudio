<?php
namespace App\Helper;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Admin\Page;
use App\Models\User;
use App\Models\CustomerConversion;
use App\Models\Quote;
use App\Models\Customers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class UserHelper {

    public static function change_dateformat($getdate){

        if(isset($getdate) && !empty($getdate)){

                $chk_format = strchr($getdate,"-");

                if($chk_format!=""){

                    $split_date = explode("-",$getdate);

                    // $final_date = trim($split_date[2])."-".trim($split_date[1])."-".trim($split_date[0]);
                    $final_date = trim($split_date[2])."-".trim($split_date[0])."-".trim($split_date[1]);

                    return $final_date;

                }else{

                    return true;

                }

        }else {

            return true;

        }

    }

    public static function display_dateformat($getdate){

        if(isset($getdate) && !empty($getdate)){

            if($getdate == "0000-00-00"){ // Default date

                return "";

            }else {

                $split_date = explode("-",$getdate);

                $final_date = trim($split_date[2])."-".trim($split_date[1])."-".trim($split_date[0]);

                return $final_date;

            }

        }else{

            return "";

        }

    }


    /**
     * Convert a user to a customer for a specific artist and send the consent email.
     *
     * @param App\Models\Appointment $appointment
     * @return bool
     */
    public static function convertToCustomer($appointment)
    {
        $userId = $appointment->user_id;
        $artistId = $appointment->artist_id;
        $quoteId = $appointment->quote_id;
        $appointmentId = $appointment->appointment_identifier;

        // Check if the customer is already converted for this artist
        $isConverted = CustomerConversion::where('user_id', $userId)
            ->where('artist_id', $artistId)
            ->exists();

        // If not converted, convert the customer
        if (!$isConverted) {
            try {
                $user = User::with('leadSource')->findOrFail($userId);
                $artist = User::findOrFail($artistId);

                if (Auth::guard('artists')->check()) {
                    // Check if customer already exists with this email
                    $newCustomer = User::where('email', $user->email)
                        ->where('type', 'customer')
                        ->first();

                    $artistId = Auth::guard('artists')->id();
                    $now = now('America/Los_Angeles');

                    // Check if this email belongs to an existing artist (for artist-to-artist walkin referral)
                    $existingArtist = User::where('email', $user->email)
                        ->where('type', 'artist')
                        ->first();

                    $customerPassword = $existingArtist ? $existingArtist->password : $user->password;

                    if (!$newCustomer) {
                        $newCustomer = User::create([
                            'name' => $user->name,
                            'email' => $user->email,
                            'phone' => $user->phone,
                            'address' => $user->address,
                            'address2' => $user->address2,
                            'country' => $user->country,
                            'state' => $user->state,
                            'city' => $user->city,
                            'zipcode' => $user->zipcode,
                            'latitude' => $user->latitude,
                            'longitude' => $user->longitude,
                            'username' => $user->username . '_customer_' . time(),
                            'password' => $customerPassword,
                            'type' => 'customer',
                            'created_by' => $artistId,
                            'coverted_date' => $now,
                            'from_type' => 'walkin-customer',
                            'original_email' => $user->email,
                        ]);
                    } else {
                        // Update existing customer with conversion info
                        $newCustomer->update([
                            'created_by' => $artistId,
                            'coverted_date' => $now,
                            'from_type' => 'walkin-customer',
                            'original_email' => $user->email,
                            'password' => $customerPassword,
                        ]);
                    }

                    // Log the conversion
                    CustomerConversion::create([
                        'user_id' => $newCustomer->id,
                        'artist_id' => $artistId,
                        'converted_at' => now('America/Los_Angeles'),
                    ]);

                    // Create Customers record
                    Customers::firstOrCreate(
                        ['user_id' => $newCustomer->id],
                        ['email' => $user->email, 'status' => 1]
                    );

                    // Update appointment to point to new customer user
                    $appointment->user_id = $newCustomer->id;
                    $appointment->save();

                    // Update quote to point to new customer user (for consent form link)
                    if ($quoteId) {
                        Quote::where('id', $quoteId)->update(['user_id' => $newCustomer->id]);
                    }

                    $user = $newCustomer;
                    $userId = $newCustomer->id;



                    // Send the consent email only if link_send_status is not 2
                    if ($quoteId) {

                        $quote = Quote::find($quoteId);
                        // Update the quote's link_send_status if quoteId is provided
                        if ($quote) {
                            Quote::where('id', $quoteId)->update(['pdf_path' =>null,'link_send_status' => '1']);
                              self::sendConsentEmail($user->email, $artist, $userId, $artistId, $quoteId, $appointmentId);
                        }
                        // if ($quote && $quote->link_send_status != '2') {
                        //     self::sendConsentEmail($user->email, $artist, $userId, $artistId, $quoteId, $appointmentId);
                        // }
                    } else {
                        self::sendConsentEmail($user->email, $artist, $userId, $artistId, $quoteId, $appointmentId);
                    }

                    return true;
                }
            } catch (\Exception $e) {
                Log::error("Failed to convert user to customer: " . $e->getMessage());
                return false;
            }
        }else{
            //Already Converted but check consent form submission
            // Find the converted customer for this artist
            $conversion = CustomerConversion::where('user_id', $userId)
                ->where('artist_id', $artistId)
                ->first();
            
            $customerUserId = $conversion ? $conversion->user_id : $userId;
            $user = User::with('leadSource')->findOrFail($customerUserId);
            $artist = User::findOrFail($artistId);
            
            if (Auth::guard('artists')->check()) {
                // Send the consent email only if link_send_status is not 2
                if ($quoteId) {
                    $quote = Quote::find($quoteId);
                    if ($quote && $quote->link_send_status != '2') {
                        self::sendConsentEmail($user->email, $artist, $customerUserId, $artistId, $quoteId, $appointmentId);
                    }
                } else {
                    self::sendConsentEmail($user->email, $artist, $customerUserId, $artistId, $quoteId, $appointmentId);
                }
            }
        }

        return false;
    }

    /**
     * Send the TATTOO INFORMED CONSENT & MEDICAL HISTORY email.
     *
     * @param string $toEmail
     * @param User $artist
     * @param int $userId
     * @param int $artistId
     * @param int|null $quoteId
     * @param string|null $appointmentId
     */
    private static function sendConsentEmail($toEmail, $artist, $userId, $artistId, $quoteId = null, $appointmentId = null)
    {


        try {
            // Check if the quote's link_send_status is not 2
            if ($quoteId) {
                $quote = Quote::find($quoteId);
                if ($quote && $quote->link_send_status == '2') {
                    return;
                }
            }


            $subject = 'TATTOO INFORMED CONSENT & MEDICAL HISTORY';
            if ($appointmentId) {
                $subject .= ' – Appointment ID: #' . $appointmentId;
            }

            // Signed, expiring /consent/<token> link; the old /consent/{user}/{artist}/{quote} links no longer open.
            $quote = $quoteId ? Quote::find($quoteId) : null;
            if (! $quote) {
                Log::warning("Consent email skipped: no quote for user {$userId} / artist {$artistId}");
                return;
            }
            app(\App\Domain\Bookings\Services\ConsentLinkMailer::class)->send($quote, $appointmentId, $toEmail);

            // Update the quote's link_send_status if quoteId is provided
            if ($quoteId) {
                Quote::where('id', $quoteId)->update(['pdf_path' =>null,'link_send_status' => '1']);
            }
        } catch (\Throwable $th) {
            Log::error("Email sending failed: " . $th->getMessage());
        }
    }

    /**
     * Build notification message for referral credit to referring artist
     */
    public static function buildReferralCreditNotificationForReferringArtist($referral, $referringArtist, $referredArtist)
    {
        $message = "<strong>Congratulations!</strong><br><br>";
        $message .= "You've earned a $" . ($referral->credit ?? '25.00') . " credit for your referral.<br><br>";
        $message .= "<strong>Referred Artist:</strong> {$referredArtist->name}<br>";
        $message .= "<strong>Date:</strong> " . now('America/Los_Angeles')->format('m/d/Y');

        return $message;
    }

    /**
     * Build notification message for referral credit to referred artist
     */
    public static function buildReferralCreditNotificationForReferredArtist($referral, $referringArtist, $referredArtist)
    {
        $message = "<strong>Welcome to TattooMe!</strong><br><br>";
        $message .= "As a special thank you for being referred by {$referringArtist->name},<br>";
        $message .= "we've granted you 2 months of free subscription.<br><br>";
        $message .= "<strong>Date:</strong> " . now('America/Los_Angeles')->format('m/d/Y');

        return $message;
    }

    /**
     * Build notification message for referral signup to referring artist
     */
    public static function buildReferralSignupNotification($referral, $referringArtist, $referredArtist)
    {
        $message = "<strong>Great News!</strong><br><br>";
        $message .= "Your referred artist {$referredArtist->name} has joined TattooMe.<br><br>";
        $message .= "<strong>Date:</strong> " . now('America/Los_Angeles')->format('m/d/Y');

        return $message;
    }
}
