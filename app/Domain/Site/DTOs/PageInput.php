<?php

declare(strict_types=1);

namespace App\Domain\Site\DTOs;

use App\Domain\Site\Enums\SitePageStatus;

/**
 * A page save from the editor (validated). `has` lists the optional fields that were sent: a field that
 * was not sent keeps its stored value.
 */
final readonly class PageInput
{
    /**
     * @param  array<string, mixed>|null  $hero
     * @param  list<array<string, mixed>>|null  $blocks
     * @param  array<string, string>|null  $fields
     * @param  list<string>  $has
     */
    public function __construct(
        public string $title,
        public ?string $path,
        public ?array $hero,
        public ?array $blocks,
        public ?array $fields,
        public ?string $seoTitle,
        public ?string $seoDescription,
        public ?string $ogImage,
        public ?bool $noindex,
        public ?SitePageStatus $status,
        public ?string $baseUpdatedAt,
        public array $has,
    ) {}

    public function sent(string $field): bool
    {
        return in_array($field, $this->has, true);
    }
}
