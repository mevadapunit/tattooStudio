<?php

declare(strict_types=1);

namespace App\Domain\Billing\DTOs;

/** What a table export contains: file name, title lines, columns and the source rows. */
final readonly class ExportSpec
{
    /**
     * @param  list<ExportColumn>  $columns
     * @param  iterable<mixed>  $rows
     */
    public function __construct(
        public string $filename,
        public string $title,
        public ?string $subtitle,
        public array $columns,
        public iterable $rows,
    ) {}
}
