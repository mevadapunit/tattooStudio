<?php

declare(strict_types=1);

namespace App\Domain\Search\DTOs;

/**
 * Parsed query: free text, numeric id (`123` or `#123`) and digits for phone matching.
 * A leading "#" is a prefix, not part of the value.
 */
final readonly class SearchTerm
{
    public function __construct(
        public string $text,
        public ?int $id,
        public ?string $digits,
    ) {}

    public static function parse(string $raw): self
    {
        $text = (string) preg_replace('/^#+\s*/', '', trim($raw));
        $id = preg_match('/^#?(\d{1,9})$/', $text, $m) === 1 ? (int) $m[1] : null;
        $digits = (string) preg_replace('/\D/', '', $text);

        return new self($text, $id, strlen($digits) >= 3 ? $digits : null);
    }

    public function isEmpty(): bool
    {
        return $this->text === '';
    }

    /** LIKE pattern with wildcards escaped. */
    public function like(): string
    {
        return '%'.addcslashes($this->text, '%_\\').'%';
    }

    public function lower(): string
    {
        return mb_strtolower($this->text);
    }

    public function isId(int|string|null $id): bool
    {
        return $this->id !== null && $this->id === (int) $id;
    }

    /** Numbers (ids, phone numbers) are matched exactly in the database too, not only by the index. */
    public function isNumeric(): bool
    {
        return $this->id !== null || $this->digits !== null;
    }
}
