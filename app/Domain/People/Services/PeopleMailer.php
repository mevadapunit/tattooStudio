<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\People\Mail\PeopleMail;
use App\Models\ArtistAccountRequest;
use Illuminate\Contracts\Mail\Mailer;
use Psr\Log\LoggerInterface;

/** Artist request decision emails (tattoome-next artistRequestApprovedEmail / artistRequestRejectedEmail). */
final class PeopleMailer
{
    public function __construct(private readonly Mailer $mailer, private readonly LoggerInterface $log) {}

    public function requestApproved(ArtistAccountRequest $r): void
    {
        $steps = [
            "We're setting up your artist account now.",
            "You'll receive a separate welcome email with a link to choose your password.",
            'Sign in and finish your profile so clients can find and book you.',
        ];
        $body = $this->p('Hi '.$this->e($r->first_name).',')
            .$this->p('Good news: your request to join TattooMe as an artist has been approved.')
            .$this->p('<strong>What happens next</strong>')
            .$this->list($steps)
            .$this->callout("Can't find the welcome email? Check your spam or promotions folder, or reply to this email and we'll help.", 'brand')
            .$this->p('Welcome aboard!<br>The TattooMe Team');

        $this->send($r->email, 'Artist Account Request Approved - TattooMe', $this->layout('Request approved', 'Your request was approved', $body, "You're in. Watch for your welcome email with your set-password link."), 'people.artist_request_approved');
    }

    public function requestRejected(ArtistAccountRequest $r, ?string $reason): void
    {
        $admin = $this->e((string) config('mail.from.address', 'info@tattoome.net'));
        $body = $this->p('Hi '.$this->e($r->first_name).',')
            .$this->p("Thank you for your interest in joining TattooMe. After reviewing your request, we're unable to approve it at this time.")
            .($reason ? $this->callout(nl2br($this->e($reason)), 'neutral', 'Note from our team') : '')
            .$this->p("If you have questions, reply to <a href=\"mailto:{$admin}\">{$admin}</a>.")
            .$this->p('The TattooMe Team');

        $this->send($r->email, 'Artist Account Request - TattooMe', $this->layout('Request not approved', 'About your artist account request', $body, "We've reviewed your request to join TattooMe as an artist."), 'people.artist_request_rejected');
    }

    private function send(string $to, string $subject, string $html, string $template): void
    {
        try {
            $this->mailer->to($to)->send(new PeopleMail($subject, $html, $template));
        } catch (\Throwable $e) {
            $this->log->error("People mail {$template} to {$to} failed: ".$e->getMessage());
        }
    }

    private function e(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }

    private function p(string $html): string
    {
        return '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#1f2937">'.$html.'</p>';
    }

    /** @param list<string> $items */
    private function list(array $items): string
    {
        $rows = array_map(fn (string $i): string => '<tr><td style="vertical-align:top;padding:3px 10px 3px 2px;color:#2f7cff;font-size:15px;line-height:1.6">&#8226;</td><td style="padding:3px 0;font-size:15px;line-height:1.6;color:#1f2937">'.$this->e($i).'</td></tr>', $items);

        return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 18px">'.implode('', $rows).'</table>';
    }

    private function callout(string $html, string $tone, ?string $title = null): string
    {
        [$bg, $bd, $bar] = $tone === 'brand' ? ['#eef4ff', '#d6e4ff', '#2f7cff'] : ['#f4f5f7', '#e5e7eb', '#9ca3af'];

        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:6px 0 20px"><tr><td style="background:'.$bg.';border:1px solid '.$bd.';border-left:4px solid '.$bar.';border-radius:10px;padding:14px 16px;font-size:14px;line-height:1.6;color:#1f2937">'
            .($title ? '<strong style="display:block;margin-bottom:4px">'.$this->e($title).'</strong>' : '').$html.'</td></tr></table>';
    }

    private function layout(string $eyebrow, string $heading, string $body, string $preheader): string
    {
        return '<!doctype html><html><body style="margin:0;background:#f4f5f7;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif">'
            .'<span style="display:none;max-height:0;overflow:hidden">'.$this->e($preheader).'</span>'
            .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px">'
            .'<table role="presentation" width="100%" style="max-width:560px;background:#fff;border-radius:16px;border:1px solid #e5e7eb"><tr><td style="padding:32px">'
            .'<p style="margin:0 0 20px;font-size:20px;font-weight:800;letter-spacing:-0.02em;color:#0d0d0d">TattooMe</p>'
            .'<p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#2f7cff">'.$this->e($eyebrow).'</p>'
            .'<h1 style="margin:0 0 20px;font-size:22px;line-height:1.3;color:#0d0d0d">'.$this->e($heading).'</h1>'
            .$body
            .'</td></tr></table><p style="margin:16px 0 0;font-size:12px;color:#6b7280">© TattooMe. All rights reserved.</p></td></tr></table></body></html>';
    }
}
