<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Enums\OtpPurpose;
use App\Domain\Auth\Mail\SecurityMail;
use Illuminate\Contracts\Mail\Mailer;
use Psr\Log\LoggerInterface;

/** Builds and sends the auth emails. Best effort: a mail failure is logged, never shown as a sign-in error. */
final class AuthMailer
{
    public function __construct(private readonly Mailer $mailer, private readonly LoggerInterface $log) {}

    private const PURPOSE = [
        'verify_email' => ['Verify your email', 'Verify your email', 'Use this code to verify your email address.', "If you didn't create a TattooMe account, you can safely ignore this email."],
        'login' => ['Your sign-in code', 'Sign-in code', 'Use this code to finish signing in.', "If you didn't try to sign in, someone may know your password. Change it as soon as you can."],
        'two_step' => ['Confirm your two-step login change', 'Two-step login', 'Use this code to confirm a change to two-step login on your account.', "If you didn't ask for this, someone may be signed in to your account. Change your password as soon as you can."],
        'reset_password' => ['Reset your password', 'Password reset', 'Use this code to reset your password.', "If you didn't ask to reset your password, you can ignore this email. Your password stays the same."],
    ];

    private function e(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }

    private function p(string $html): string
    {
        return '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#1f2937">'.$html.'</p>';
    }

    private function callout(string $html, string $tone, string $title): string
    {
        [$bg, $bd] = $tone === 'danger' ? ['#fef2f2', '#fecaca'] : ['#fffbeb', '#fde68a'];

        return '<div style="margin:0 0 16px;padding:14px 16px;border:1px solid '.$bd.';background:'.$bg.';border-radius:12px;font-size:14px;line-height:1.55;color:#1f2937"><strong style="display:block;margin-bottom:4px">'.$this->e($title).'</strong>'.$html.'</div>';
    }

    private function button(string $href, string $label, string $tone = 'brand'): string
    {
        $bg = $tone === 'danger' ? '#dc2626' : '#2f7cff';

        return '<p style="margin:8px 0 20px"><a href="'.$this->e($href).'" style="display:inline-block;padding:12px 22px;border-radius:10px;background:'.$bg.';color:#fff;font-weight:600;text-decoration:none;font-size:15px">'.$this->e($label).'</a></p>';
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

    private function adminEmail(): string
    {
        return (string) config('spa_auth.security_contact', 'info@tattoome.net');
    }

    private function notYou(string $what): string
    {
        $a = $this->e($this->adminEmail());

        return $this->callout("Reset your password right away and contact <a href=\"mailto:{$a}\">{$a}</a> so we can secure your account.", 'danger', "If {$what} wasn't you");
    }

    public function send(string $to, string $subject, string $html, string $template): void
    {
        try {
            $this->mailer->to($to)->send(new SecurityMail($subject, $html, $template));
        } catch (\Throwable $e) {
            $this->log->error("Auth mail {$template} to {$to} failed: ".$e->getMessage());
        }
    }

    public function otp(string $to, ?string $name, string $code, OtpPurpose $purpose): void
    {
        [$subject, $eyebrow, $lead, $ignore] = self::PURPOSE[$purpose->value];
        $name = $name ?: 'there';
        $codeBox = '<p style="margin:4px 0 20px;text-align:center"><span style="display:inline-block;padding:14px 22px;border-radius:12px;background:#f3f4f6;font-family:SFMono-Regular,Menlo,Consolas,monospace;font-size:30px;font-weight:700;letter-spacing:.3em;color:#0d0d0d">'.$code.'</span></p>';
        $body = $this->p('Hi '.$this->e($name).',').$this->p($lead).$codeBox
            .$this->callout('This code expires in <strong>10 minutes</strong> and works once. TattooMe will never ask you for it by phone, text or email, so never share it with anyone.', 'warning', 'Keep this code private')
            .$this->p($this->e($ignore));
        $this->send($to, "{$code} is your TattooMe code — ".strtolower($subject), $this->layout($eyebrow, $subject, $body, "Your code: {$code}. It expires in 10 minutes."), "auth.otp.{$purpose->value}");
    }

    public function passwordChanged(string $to, string $name): void
    {
        $a = $this->e($this->adminEmail());
        $body = $this->p('Hi '.$this->e($name).',')
            .$this->p("Your password was just changed and all other sessions were signed out. If you made this change, there's nothing else to do.")
            .$this->callout("Reset your password immediately and contact <a href=\"mailto:{$a}\">{$a}</a> so we can secure your account.", 'danger', "If this wasn't you")
            .$this->button(url('/forgot-password'), 'Reset my password', 'danger');
        $this->send($to, 'Your TattooMe password was changed', $this->layout('Security alert', 'Password changed', $body, 'For your security, all other sessions were signed out.'), 'auth.password_changed');
    }

    public function twoFactorEnabled(string $to, string $name, string $method): void
    {
        $how = $method === 'email' ? 'a 6-digit code we email to you' : 'a 6-digit code from your authenticator app';
        $body = $this->p('Hi '.$this->e($name).',')
            .$this->p("Two-step login was just turned on for your TattooMe account. From now on, signing in needs your password and {$how}.")
            .$this->p("Keep your backup codes somewhere safe: each one lets you sign in once if you can't get a code.")
            .$this->notYou('this');
        $this->send($to, 'Two-step login was turned on', $this->layout('Security', 'Two-step login is on', $body, "From now on, signing in needs your password and {$how}."), 'security.2fa_enabled');
    }

    public function twoFactorDisabled(string $to, string $name): void
    {
        $body = $this->p('Hi '.$this->e($name).',')
            .$this->p('Two-step login was just turned off for your TattooMe account. Signing in now needs only your password. You can turn it back on any time in your account settings.')
            .$this->notYou('this').$this->button(url('/sign-in'), 'Sign in');
        $this->send($to, 'Two-step login was turned off', $this->layout('Security alert', 'Two-step login is off', $body, 'Signing in to your account now needs only your password.'), 'security.2fa_disabled');
    }

    public function backupCodes(string $to, string $name): void
    {
        $body = $this->p('Hi '.$this->e($name).',').$this->p('New backup codes were just created for your TattooMe account. The old ones no longer work.').$this->notYou('this');
        $this->send($to, 'New two-step login backup codes', $this->layout('Security', 'New backup codes', $body, 'Your old backup codes no longer work.'), 'security.2fa_backup_codes');
    }

    public function newSignIn(string $to, string $name, string $when, string $device, string $ip): void
    {
        $rows = '';
        foreach ([['When', $when], ['Device', $device], ['IP address', $ip]] as [$k, $v]) {
            $rows .= '<tr><td style="padding:6px 12px 6px 0;color:#6b7280;font-size:14px">'.$k.'</td><td style="padding:6px 0;font-size:14px;font-weight:600;color:#111827">'.$this->e($v).'</td></tr>';
        }
        $body = $this->p('Hi '.$this->e($name).',')
            .$this->p("Your TattooMe account was just signed in to from a browser or network we haven't seen recently.")
            .'<table role="presentation" style="margin:0 0 16px;border-collapse:collapse">'.$rows.'</table>'
            .$this->p("If this was you, there's nothing to do.").$this->notYou('this sign-in')
            .$this->button(url('/forgot-password'), 'Reset my password', 'danger');
        $this->send($to, 'New sign-in to your TattooMe account', $this->layout('Security', 'New sign-in', $body, "{$device} · {$when}"), 'security.new_sign_in');
    }

    public function setPasswordInvite(string $to, string $name, string $url, string $role, bool $resend): void
    {
        $lead = match ($role) {
            'customer' => 'An account was created for you on TattooMe so you can manage your tattoo appointments, forms and invoices.',
            'sales' => 'A TattooMe sales team account was created for you.',
            default => 'Your TattooMe artist account is ready.',
        };
        $validity = 'This link is valid for 7 days and can be used once.'.($resend ? ' Any earlier set-password links no longer work.' : '');
        $body = $this->p('Hi '.$this->e($name).',').$this->p($lead).$this->p('Choose a password to finish setting up your account.')
            .$this->button($url, 'Set my password')
            .$this->callout($validity, 'warning', 'Link expires in 7 days')
            .$this->p("If you didn't expect this email, you can ignore it.");
        $this->send(
            $to,
            $resend ? 'Your TattooMe set-password link' : 'Set your TattooMe password',
            $this->layout($resend ? 'New set-password link' : 'Finish your setup', 'Set your password', $body, $resend ? "Here's a fresh link to choose your password." : 'One quick step: choose a password to activate your account.'),
            'people.set_password',
        );
    }
}
