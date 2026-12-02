<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Models\Subscription;

class FreePlanAssignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $artist;
    public $assignedBy;
    public $subscription;
    // public $nextPaymentDate; // Pre-formatted date (string)
    public $expiresAt;       // Pre-formatted date (string)

    /**
     * Create a new message instance.
     *
     * @param User $artist
     * @param User $assignedBy
     * @param Subscription $subscription
     * @param string $nextPaymentDate
     * @param string $expiresAt
     */
    public function __construct(
        User $artist,
        User $assignedBy,
        Subscription $subscription,
        // string $nextPaymentDate,
        string $expiresAt
    ) {
        $this->artist = $artist;
        $this->assignedBy = $assignedBy;
        $this->subscription = $subscription;
        // $this->nextPaymentDate = $nextPaymentDate;
        $this->expiresAt = $expiresAt;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Free Plan Assigned - TattooMe Subscription')
                    ->view('emails.free_plan_assigned');
    }
}