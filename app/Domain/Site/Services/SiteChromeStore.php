<?php

declare(strict_types=1);

namespace App\Domain\Site\Services;

use App\Domain\Site\Enums\SitePageKind;
use App\Domain\Site\Enums\SitePageStatus;
use App\Domain\Site\Exceptions\SiteRuleViolation;
use App\Domain\Site\Support\Iso;
use App\Models\Spa\Site\SitePage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Header & footer settings (system_settings "site.chrome") and the custom footer design (the hidden PART page
 * "site-footer"). Null settings: the website uses its built-in tattoome.net header & footer.
 */
final class SiteChromeStore
{
    public const KEY = 'site.chrome';

    public const FOOTER_PART_PATH = 'site-footer';

    private const MAX_BYTES = 200_000;

    public function __construct(private readonly SiteChromeValidator $validator, private readonly HtmlSanitizer $sanitizer) {}

    /** @return array{chrome: array<string, mixed>|null, updatedAt: ?string} */
    public function read(): array
    {
        $row = DB::table('system_settings')->where('key', self::KEY)->first();
        if ($row === null || ! $row->value) {
            return ['chrome' => null, 'updatedAt' => null];
        }
        $raw = json_decode((string) $row->value, true);
        [$chrome, $errors] = is_array($raw) ? $this->validator->parse($raw) : [null, ['chrome' => 'invalid']];

        return ['chrome' => $errors ? null : $chrome, 'updatedAt' => Iso::from($row->updated_at)];
    }

    public function footerPart(): ?SitePage
    {
        return SitePage::query()->where('path', self::FOOTER_PART_PATH)->first(['id', 'kind', 'blocks', 'updated_at']);
    }

    /** Blocks of the custom footer design, or null when there is none. */
    public function footerBlocks(): ?array
    {
        $part = $this->footerPart();

        return $part?->kind === SitePageKind::Part->value ? ($part->blocks ?? []) : null;
    }

    /**
     * Validated settings ([value, errors]).
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public function validate(mixed $raw): array
    {
        return $this->validator->parse($raw);
    }

    /**
     * Saves validated settings. `$baseUpdatedAt` (when given) must match the stored version.
     *
     * @param  array<string, mixed>  $chrome
     */
    public function save(array $chrome, bool $checkBase, ?string $baseUpdatedAt): string
    {
        $current = $this->read();
        if ($checkBase && $current['updatedAt'] !== null && $baseUpdatedAt !== $current['updatedAt']) {
            throw SiteRuleViolation::conflict('Someone else saved the header & footer after you opened them. Reload to see their changes.');
        }
        $value = (string) json_encode($chrome, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (strlen($value) > self::MAX_BYTES) {
            throw SiteRuleViolation::badRequest('Too much in the header & footer settings.');
        }
        $now = now()->startOfSecond();
        $row = DB::table('system_settings')->where('key', self::KEY)->first();
        if ($row !== null) {
            // The stamp always moves forward (second precision), so a later save is never mistaken for this one.
            $previous = Carbon::parse($row->updated_at);
            DB::table('system_settings')->where('key', self::KEY)->update(['value' => $value, 'updated_at' => $previous->lt($now) ? $now : $previous->addSecond()]);
        } else {
            DB::table('system_settings')->insert(['key' => self::KEY, 'value' => $value, 'created_at' => $now, 'updated_at' => $now]);
        }
        Log::info('site_pages.chrome_update', ['footer' => $chrome['footer']['mode'] ?? null, 'menuItems' => count($chrome['header']['menu'] ?? [])]);

        return (string) $this->read()['updatedAt'];
    }

    public function reset(): void
    {
        DB::table('system_settings')->where('key', self::KEY)->delete();
        Log::info('site_pages.chrome_reset');
    }

    /**
     * The page that holds the custom footer design (made on first use, starting from `blocks`).
     *
     * @param  list<array<string, mixed>>  $blocks
     */
    public function footerPage(array $blocks, ?int $userId): SitePage
    {
        $existing = SitePage::query()->where('path', self::FOOTER_PART_PATH)->first();
        if ($existing !== null) {
            if ($existing->kind !== SitePageKind::Part->value) {
                throw SiteRuleViolation::conflict('The address /'.self::FOOTER_PART_PATH.' is used by a normal page. Rename that page first.');
            }

            return $existing;
        }

        return SitePage::query()->create([
            'kind' => SitePageKind::Part->value,
            'path' => self::FOOTER_PART_PATH,
            'title' => 'Footer design',
            'status' => SitePageStatus::Published->value,
            'locked_path' => true,
            'noindex' => true,
            'blocks' => $this->sanitizer->deep($blocks),
            'updated_by_id' => $userId,
        ]);
    }
}
