<?php

declare(strict_types=1);

namespace App\Models\Spa\Reviews;

use App\Domain\Bookings\Enums\ReviewStatus;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A customer's review of a finished tattoo (table `customer_reviews`). The emailed link carries a
 * random token; only its SHA-256 is stored in `token_hash`.
 *
 * @property int $id
 * @property int $artist_id
 * @property int|null $customer_id
 * @property int|null $appointment_id
 * @property int|null $payment_id
 * @property string|null $email
 * @property string $customer_name
 * @property string|null $design_name
 * @property string|null $token_hash
 * @property string|null $skip_reason
 * @property Carbon $requested_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $reminded_at
 * @property int|null $rating
 * @property string|null $comment
 * @property Carbon|null $submitted_at
 */
final class CustomerReview extends Model
{
    public const SKIP_NO_EMAIL = 'no_email';

    protected $table = 'customer_reviews';

    protected $guarded = ['id'];

    protected $casts = [
        'requested_at' => 'datetime',
        'expires_at' => 'datetime',
        'reminded_at' => 'datetime',
        'submitted_at' => 'datetime',
        'rating' => 'integer',
    ];

    public function artist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artist_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function status(?Carbon $now = null): ReviewStatus
    {
        if ($this->submitted_at) {
            return ReviewStatus::Reviewed;
        }
        if ($this->skip_reason) {
            return ReviewStatus::NoEmail;
        }

        return $this->expires_at && $this->expires_at->lt($now ?? now()) ? ReviewStatus::Expired : ReviewStatus::Waiting;
    }

    /** @param Builder<self> $query */
    public function scopeWithStatus(Builder $query, ReviewStatus $status, ?Carbon $now = null): void
    {
        $now ??= now();
        match ($status) {
            ReviewStatus::Reviewed => $query->whereNotNull('submitted_at'),
            ReviewStatus::NoEmail => $query->whereNull('submitted_at')->whereNotNull('skip_reason'),
            ReviewStatus::Expired => $query->whereNull('submitted_at')->whereNull('skip_reason')->where('expires_at', '<', $now),
            ReviewStatus::Waiting => $query->whereNull('submitted_at')->whereNull('skip_reason')->where('expires_at', '>=', $now),
        };
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
