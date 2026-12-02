<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Mail;

/**
 * Small HTML builder for the bookings emails, same look as the other TattooMe emails
 * (wording follows tattoome-next's mail templates).
 */
final class MailComposer
{
    /** @var list<string> */
    private array $parts = [];

    public static function e(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }

    public function p(string $html): self
    {
        $this->parts[] = '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#1f2937">'.$html.'</p>';

        return $this;
    }

    public function small(?string $html): self
    {
        if ($html) {
            $this->parts[] = '<p style="margin:0 0 10px;font-size:13px;line-height:1.55;color:#6b7280">'.$html.'</p>';
        }

        return $this;
    }

    public function raw(string $html): self
    {
        $this->parts[] = $html;

        return $this;
    }

    /** @param array<int, array{0: string, 1: ?string}> $rows */
    public function rows(array $rows, string $title): self
    {
        $cells = '';
        foreach ($rows as [$label, $value]) {
            if ($value === null || $value === '') {
                continue;
            }
            $cells .= '<tr><td style="padding:6px 12px 6px 0;font-size:14px;color:#6b7280;white-space:nowrap">'.self::e($label).'</td>'
                .'<td style="padding:6px 0;font-size:14px;font-weight:600;color:#111827">'.self::e($value).'</td></tr>';
        }
        if ($cells !== '') {
            $this->parts[] = '<div style="margin:0 0 18px;padding:14px 16px;border:1px solid #e5e7eb;border-radius:12px">'
                .'<p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#6b7280">'.self::e($title).'</p>'
                .'<table role="presentation" style="border-collapse:collapse">'.$cells.'</table></div>';
        }

        return $this;
    }

    public function callout(?string $html, string $tone, string $title): self
    {
        if (! $html) {
            return $this;
        }
        [$bg, $bd] = match ($tone) {
            'warning' => ['#fffbeb', '#fde68a'],
            'success' => ['#f0fdf4', '#bbf7d0'],
            default => ['#f9fafb', '#e5e7eb'],
        };
        $this->parts[] = '<div style="margin:0 0 16px;padding:14px 16px;border:1px solid '.$bd.';background:'.$bg.';border-radius:12px;font-size:14px;line-height:1.55;color:#1f2937">'
            .'<strong style="display:block;margin-bottom:4px">'.self::e($title).'</strong>'.$html.'</div>';

        return $this;
    }

    public function button(string $href, string $label): self
    {
        $this->parts[] = '<p style="margin:8px 0 20px"><a href="'.self::e($href).'" style="display:inline-block;padding:12px 22px;border-radius:10px;background:#2f7cff;color:#fff;font-weight:600;text-decoration:none;font-size:15px">'.self::e($label).'</a></p>';

        return $this;
    }

    public function render(string $eyebrow, string $heading, string $preheader): string
    {
        return '<!doctype html><html><body style="margin:0;background:#f4f5f7;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif">'
            .'<span style="display:none;max-height:0;overflow:hidden">'.self::e($preheader).'</span>'
            .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px">'
            .'<table role="presentation" width="100%" style="max-width:560px;background:#fff;border-radius:16px;border:1px solid #e5e7eb"><tr><td style="padding:32px">'
            .'<p style="margin:0 0 20px;font-size:20px;font-weight:800;letter-spacing:-0.02em;color:#0d0d0d">TattooMe</p>'
            .'<p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#2f7cff">'.self::e($eyebrow).'</p>'
            .'<h1 style="margin:0 0 20px;font-size:22px;line-height:1.3;color:#0d0d0d">'.self::e($heading).'</h1>'
            .implode('', $this->parts)
            .'</td></tr></table><p style="margin:16px 0 0;font-size:12px;color:#6b7280">© TattooMe. All rights reserved.</p></td></tr></table></body></html>';
    }
}
