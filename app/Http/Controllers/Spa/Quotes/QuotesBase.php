<?php

namespace App\Http\Controllers\Spa\Quotes;

use App\Domain\Bookings\Services\ConsentLinkMailer;

use App\Http\Controllers\Spa\SpaController;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Shared helpers for the quotes module (quotes, walk-ins, consent / medical form, comments).
 * Quotes: quote_type 0 = customer request, 1 = walk-in; isarchive 0/1;
 * link_send_status 0 = consent link not sent, 1 = sent, 2 = form submitted (pdf_path set).
 */
abstract class QuotesBase extends SpaController
{
    /** A quote (or walk-in) the current user may act on, or 404. */
    protected function ownQuote(int $id, ?int $type = null): Quote
    {
        $quote = Quote::with('user', 'artist')->when($type !== null, fn ($q) => $q->where('quote_type', $type))->find($id);
        if (!$quote || !$this->canSeeArtist((int) $quote->artist_id)) {
            $this->notFound($type === 1 ? 'This walk-in' : 'This quote');
        }
        return $quote;
    }

    /** ?from=&to= (Y-m-d) on created_at, like the Blade start/end date filters. */
    protected function dateRange(Builder $query, Request $request, string $column = 'created_at'): void
    {
        $from = $this->parseDay($request->query('from'));
        $to = $this->parseDay($request->query('to'));
        if ($from) {
            $query->where($column, '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $query->where($column, '<=', $to . ' 23:59:59');
        }
    }

    protected function parseDay($value): ?string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /** Artists for the Artist filter / picker (ADMIN: all, SALES: theirs, ARTIST: none). */
    protected function artistOptions(): array
    {
        if ($this->role() === 'ARTIST') {
            return [];
        }
        return $this->artistScope(User::where('type', 'artist'), 'id')
            ->orderBy('name')->get(['id', 'name'])
            ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->values()->all();
    }

    protected function person(?User $u): ?array
    {
        if (!$u) {
            return null;
        }
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'phone' => $u->phone,
            'avatarUrl' => $this->avatar($u->profile_image),
        ];
    }

    protected function avatar(?string $file): ?string
    {
        if (!$file) {
            return null;
        }
        $path = 'storage/ProfileImage/' . $file;
        return File::exists(public_path($path)) ? asset($path) : null;
    }

    protected function consentState($status): string
    {
        return match ((string) $status) {
            '2' => 'submitted',
            '1' => 'sent',
            default => 'not_sent',
        };
    }

    protected function money($v): ?float
    {
        return $v === null || $v === '' ? null : round((float) $v, 2);
    }

    /**
     * The consent / medical history email with a signed, expiring /consent/<token> link
     * (ConsentLinkMailer). Returns false when sending failed (logged).
     */
    protected function sendConsentMail(string $toEmail, User $artist, int $userId, int $quoteId, ?string $appointmentIdentifier = null): bool
    {
        $quote = Quote::find($quoteId);

        return $quote !== null && app(ConsentLinkMailer::class)->send($quote, $appointmentIdentifier, $toEmail);
    }

    /** "address, city, state, country, zip" for the consent header (same rules as the Blade form). */
    protected function artistAddress(?object $a): string
    {
        if (!$a) {
            return '';
        }
        $full = trim($a->address ?? '');
        $parts = [];
        foreach (['city', 'state', 'country', 'zipcode'] as $k) {
            if (!empty($a->{$k}) && stripos($full, (string) $a->{$k}) === false) {
                $parts[] = $a->{$k};
            }
        }
        if ($parts) {
            $full .= ($full !== '' ? ', ' : '') . implode(', ', $parts);
        }
        if ($full === '') {
            $full = collect([$a->address2 ?? null, $a->city ?? null, $a->state ?? null, $a->country ?? null, $a->zipcode ?? null])->filter()->implode(', ');
        }
        return $full;
    }
}
