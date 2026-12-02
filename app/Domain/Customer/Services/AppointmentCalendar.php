<?php

declare(strict_types=1);

namespace App\Domain\Customer\Services;

use App\Domain\Customer\Enums\AppointmentStatus;
use App\Domain\Customer\Support\ShopTime;
use App\Models\Appointment;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

/** iCalendar export of appointments (RFC 5545: UTC times, escaped text, folded lines). */
final class AppointmentCalendar
{
    /** @param Collection<int, Appointment> $rows */
    public function download(Collection $rows, string $filename): Response
    {
        return response($this->build($rows), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store',
        ]);
    }

    /** @param Collection<int, Appointment> $rows */
    public function build(Collection $rows): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $host = parse_url($base, PHP_URL_HOST) ?: 'tattoome.net';
        $stamp = gmdate('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//TattooMe//Customer Appointments//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:TattooMe appointments'];
        foreach ($rows as $a) {
            $start = ShopTime::parse($a->start_datetime);
            if ($start === null) {
                continue;
            }
            $end = ShopTime::parse($a->end_datetime) ?? $start->addHour();
            $p = $a->artist?->artistData;
            $location = SlotFinder::travelFromMessage($a->message) ?? ($p?->shop_address ?: implode(', ', array_filter([$a->artist?->address, $a->artist?->city, $a->artist?->state])));
            $url = "{$base}/account/appointments/{$a->appointment_identifier}";
            $desc = implode("\n", array_filter([
                'Artist: '.($a->artist?->name ?? '—').($p?->shop_name ? " ({$p->shop_name})" : ''),
                'Design: '.($a->design_name ?: '—'),
                "Appointment ID: #{$a->appointment_identifier}",
                'Status: '.AppointmentStatus::labelFor($a->appointment_status),
                $a->total_quote !== null && $a->total_quote !== '' ? 'Quoted amount: $'.number_format((float) $a->total_quote, 2) : null,
                "Details: {$url}",
            ]));
            array_push(
                $lines,
                'BEGIN:VEVENT',
                "UID:appointment-{$a->id}@{$host}",
                "DTSTAMP:{$stamp}",
                'DTSTART:'.$start->utc()->format('Ymd\THis\Z'),
                'DTEND:'.$end->utc()->format('Ymd\THis\Z'),
                'SUMMARY:'.$this->escape('Tattoo – '.($a->design_name ?: 'Appointment').' with '.($a->artist?->name ?? 'artist')),
                'DESCRIPTION:'.$this->escape($desc),
                $location ? 'LOCATION:'.$this->escape($location) : null,
                'STATUS:'.$this->status($a->appointment_status),
                "URL:{$url}",
                'END:VEVENT',
            );
        }
        $lines[] = 'END:VCALENDAR';
        $lines = array_values(array_filter($lines, fn (?string $l): bool => $l !== null));

        return implode("\r\n", array_map(fn (string $l): string => $this->fold($l), $lines))."\r\n";
    }

    private function status(?string $s): string
    {
        return match (true) {
            $s !== null && (in_array($s, AppointmentStatus::DEAD, true) || $s === 'CANCELLATION_REQUESTED') => 'CANCELLED',
            in_array($s, AppointmentStatus::GOING_AHEAD, true) => 'CONFIRMED',
            default => 'TENTATIVE',
        };
    }

    private function escape(string $s): string
    {
        return preg_replace('/([,;])/', '\\\\$1', str_replace(['\\', "\r\n", "\n"], ['\\\\', '\\n', '\\n'], $s)) ?? $s;
    }

    /** Fold at 75 octets. */
    private function fold(string $line): string
    {
        $out = [];
        $buf = '';
        foreach (mb_str_split($line) as $ch) {
            if (strlen($buf.$ch) > ($out ? 74 : 75)) {
                $out[] = $buf;
                $buf = '';
            }
            $buf .= $ch;
        }
        $out[] = $buf;

        return implode("\r\n ", $out);
    }
}
