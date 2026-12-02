<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Models\Spa\Auth\MailSetting;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Mail\Factory as MailFactory;

/** Admin › Settings › Email (SMTP): save, apply at boot, and send a test with the settings on screen. */
final class MailSettingsService
{
    private const CACHE_KEY = 'tm:mail-settings';

    public function __construct(
        private readonly Config $config,
        private readonly Encrypter $encrypter,
        private readonly MailFactory $mail,
        private readonly Cache $cache,
    ) {}

    /** @return array{host: string, port: int, secure: bool, user: string, fromAddress: string, fromName: string} */
    public function fallback(): array
    {
        $m = (array) $this->config->get('mail.mailers.smtp', []);

        return [
            'host' => (string) ($m['host'] ?? ''),
            'port' => (int) ($m['port'] ?? 587),
            'secure' => ($m['encryption'] ?? null) === 'ssl',
            'user' => (string) ($m['username'] ?? ''),
            'fromAddress' => (string) $this->config->get('mail.from.address', ''),
            'fromName' => (string) $this->config->get('mail.from.name', 'TattooMe'),
        ];
    }

    /** @param array<string, mixed> $data validated MailSettingsRequest data */
    public function save(array $data, int $userId): MailSetting
    {
        $s = MailSetting::current() ?? new MailSetting;
        $s->fill([
            'enabled' => (bool) ($data['enabled'] ?? false),
            'host' => $data['host'] ?? null,
            'port' => (int) $data['port'],
            'secure' => (bool) ($data['secure'] ?? false),
            'username' => $data['user'] ?? null,
            'from_address' => $data['fromAddress'],
            'from_name' => trim((string) $data['fromName']),
            'updated_by' => $userId,
        ]);
        if (! empty($data['password'])) {
            $s->password = $this->encrypter->encryptString((string) $data['password']);
        }
        $s->save();
        $this->cache->forget(self::CACHE_KEY);

        return $s;
    }

    /** Point the default mailer at the saved SMTP server when it is switched on (read at most every 15 s). */
    public function apply(): void
    {
        $s = $this->cache->remember(self::CACHE_KEY, 15, fn (): ?array => MailSetting::current()?->only(['enabled', 'host', 'port', 'secure', 'username', 'password', 'from_address', 'from_name']));
        if (! $s || ! $s['enabled'] || ! $s['host']) {
            return;
        }
        $this->config->set([
            'mail.mailers.spa_smtp' => $this->smtp($s['host'], (int) $s['port'], (bool) $s['secure'], $s['username'], $this->decrypt($s['password'])),
            'mail.default' => 'spa_smtp',
            'mail.from.address' => $s['from_address'] ?: $this->config->get('mail.from.address'),
            'mail.from.name' => $s['from_name'] ?: $this->config->get('mail.from.name'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, message: string}
     */
    public function sendTest(array $data): array
    {
        if (empty($data['host'])) {
            return ['ok' => false, 'message' => 'Enter the SMTP server first.'];
        }
        $password = $data['password'] ?? null;
        if (! $password && ($saved = MailSetting::current())) {
            $password = $this->password($saved);
        }
        $this->config->set('mail.mailers.spa_smtp_test', $this->smtp((string) $data['host'], (int) $data['port'], (bool) ($data['secure'] ?? false), $data['user'] ?? null, $password));
        try {
            $this->mail->mailer('spa_smtp_test')->raw('This is a test email from TattooMe. Your SMTP settings work.', function ($m) use ($data): void {
                $m->to($data['to'])->from($data['fromAddress'], $data['fromName'])->subject('TattooMe test email');
            });
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Could not send: '.$e->getMessage()];
        }

        return ['ok' => true, 'message' => "Test email sent to {$data['to']}. Check that inbox (and spam)."];
    }

    public function password(MailSetting $s): ?string
    {
        return $this->decrypt($s->password);
    }

    private function decrypt(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        try {
            return $this->encrypter->decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array<string, mixed> */
    private function smtp(string $host, int $port, bool $secure, ?string $user, ?string $password): array
    {
        return ['transport' => 'smtp', 'host' => $host, 'port' => $port, 'encryption' => $secure ? 'ssl' : 'tls', 'username' => $user ?: null, 'password' => $password ?: null, 'timeout' => 15];
    }
}
