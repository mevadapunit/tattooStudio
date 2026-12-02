<?php

declare(strict_types=1);

namespace App\Domain\Site\Support;

/** Helpers for the JSON block tree of a page. */
final class BlockTree
{
    /** Number of blocks, nested ones included. */
    public static function count(mixed $blocks): int
    {
        if (! is_array($blocks) || ! array_is_list($blocks)) {
            return 0;
        }
        $n = 0;
        foreach ($blocks as $block) {
            $n += 1 + self::count(is_array($block) ? ($block['c'] ?? null) : null);
        }

        return $n;
    }

    /** Plain text of every text block (search index). */
    public static function text(mixed $blocks, int $limit = 4000): string
    {
        $out = [];
        $walk = function (mixed $list) use (&$walk, &$out): void {
            if (! is_array($list)) {
                return;
            }
            foreach ($list as $b) {
                if (! is_array($b)) {
                    continue;
                }
                foreach (['html', 'text', 'q', 'title'] as $key) {
                    if (is_string($b[$key] ?? null)) {
                        $out[] = $b[$key];
                    }
                }
                $walk($b['c'] ?? null);
                $walk($b['items'] ?? null);
            }
        };
        $walk($blocks);
        $text = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(implode(' ', $out)))));

        return mb_substr($text, 0, $limit);
    }
}
