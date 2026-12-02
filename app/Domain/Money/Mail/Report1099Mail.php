<?php

declare(strict_types=1);

namespace App\Domain\Money\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;

/** The 1099 summary (and one artist's detailed report) as PDF attachments. */
final class Report1099Mail extends Mailable
{
    use Queueable;

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<array{0: string, 1: string}>  $files  [name, PDF bytes]
     */
    public function __construct(public int $year, public ?string $shopName, public array $rows, private readonly array $files) {}

    public function build(): self
    {
        $lines = '';
        foreach ($this->rows as $r) {
            $lines .= '<tr><td style="padding:4px 8px">'.e($r['artistName']).'</td><td style="padding:4px 8px;text-align:right">$'.number_format((float) $r['net'], 2).'</td></tr>';
        }
        $from = $this->shopName ? ' from '.e($this->shopName) : '';
        $html = '<div style="font-family:Helvetica,Arial,sans-serif;font-size:14px;color:#0d0d0d">'
            ."<p>Hello,</p><p>Attached are the 1099 earnings reports for <strong>{$this->year}</strong>{$from}.</p>"
            .($lines !== '' ? '<table style="border-collapse:collapse;margin:12px 0"><tr><th style="text-align:left;padding:4px 8px">Artist</th><th style="text-align:right;padding:4px 8px">Net earnings</th></tr>'.$lines.'</table>' : '<p>No payments were recorded for this year.</p>')
            .'<p style="color:#71717a;font-size:12px">Sent from TattooMe.</p></div>';

        $mail = $this->subject("1099 Report {$this->year}")->html($html);
        foreach ($this->files as [$name, $bytes]) {
            $mail->attachData($bytes, $name, ['mime' => 'application/pdf']);
        }

        return $mail;
    }
}
