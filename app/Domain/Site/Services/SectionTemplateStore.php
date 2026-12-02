<?php

declare(strict_types=1);

namespace App\Domain\Site\Services;

use App\Domain\Site\Exceptions\SiteRuleViolation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Reusable sections ("My sections" in the editor's Add section library): one system_settings row holds them
 * all as JSON [{ id, name, createdAt, createdById, block }], newest first. Writes lock the row.
 */
final class SectionTemplateStore
{
    private const KEY = 'site.sectionTemplates';

    private const MAX_TEMPLATES = 100;

    private const MAX_BYTES = 200 * 1024;

    public function __construct(private readonly HtmlSanitizer $sanitizer) {}

    /** @return list<array{id: string, name: string, createdAt: ?string, block: array<string, mixed>}> */
    public function all(): array
    {
        return array_map(fn (array $t): array => $this->public($t), $this->read());
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array{id: string, name: string, createdAt: ?string, block: array<string, mixed>}
     */
    public function add(string $name, array $block, ?int $userId): array
    {
        $block = $this->sanitizer->deep($block);
        if (strlen((string) json_encode($block)) > self::MAX_BYTES) {
            throw SiteRuleViolation::badRequest('This section is too large to save (200 KB at most). Remove some content or split it.');
        }
        $template = [
            'id' => rtrim(strtr(base64_encode(random_bytes(9)), '+/', '-_'), '='),
            'name' => $name,
            'createdAt' => now()->utc()->format('Y-m-d\TH:i:s.v\Z'),
            'createdById' => $userId,
            'block' => $block,
        ];
        DB::transaction(function () use ($template): void {
            $this->lock();
            $list = $this->read();
            if (count($list) >= self::MAX_TEMPLATES) {
                throw SiteRuleViolation::badRequest('You can keep up to '.self::MAX_TEMPLATES.' saved sections. Delete some you no longer use first.');
            }
            $this->write([$template, ...$list]);
        });
        Log::info('site_pages.template_create', ['id' => $template['id'], 'name' => $name]);

        return $this->public($template);
    }

    /** Deletes a saved section; returns its name. */
    public function remove(string $id): string
    {
        $removed = null;
        DB::transaction(function () use ($id, &$removed): void {
            $this->lock();
            $list = $this->read();
            foreach ($list as $t) {
                if ($t['id'] === $id) {
                    $removed = $t;
                }
            }
            if ($removed === null) {
                throw SiteRuleViolation::notFound('Saved section');
            }
            $this->write(array_values(array_filter($list, fn (array $t): bool => $t['id'] !== $id)));
        });
        Log::info('site_pages.template_delete', ['id' => $id]);

        return (string) ($removed['name'] ?? 'Section');
    }

    /** @return list<array<string, mixed>> */
    private function read(): array
    {
        $value = DB::table('system_settings')->where('key', self::KEY)->value('value');
        $list = $value ? json_decode((string) $value, true) : [];

        return is_array($list) ? array_values(array_filter($list, fn (mixed $x): bool => is_array($x) && is_string($x['id'] ?? null) && is_array($x['block'] ?? null))) : [];
    }

    /** @param list<array<string, mixed>> $list */
    private function write(array $list): void
    {
        DB::table('system_settings')->where('key', self::KEY)->update(['value' => json_encode($list, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    }

    private function lock(): void
    {
        DB::table('system_settings')->insertOrIgnore(['key' => self::KEY, 'value' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('system_settings')->where('key', self::KEY)->lockForUpdate()->first();
    }

    /**
     * @param  array<string, mixed>  $t
     * @return array{id: string, name: string, createdAt: ?string, block: array<string, mixed>}
     */
    private function public(array $t): array
    {
        return ['id' => (string) $t['id'], 'name' => (string) ($t['name'] ?? ''), 'createdAt' => $t['createdAt'] ?? null, 'block' => $t['block']];
    }
}
