<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\People\Exceptions\ExpiryDateUnreadable;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Reads a BBP certificate's / tattoo license's expiry date (tattoome-next people/ai-dates.ts):
 * an OpenRouter vision model when OPENROUTER_API_KEY is set, with server-side text recognition
 * (tesseract) as a fallback. Without either the form asks for the date by hand.
 */
final class ExpiryDateReader
{
    private const EXPIRY = '/(expir|\bexp\b|valid (till|until|thru|through|to|up ?to)|good (thru|through|till)|validity|end date|renew|due date|effective (through|until)|termination date|end of validity|expiring)/i';

    private const ISSUE = '/(issue|issuance|effective (date|from)|start date|begin date|date of (completion|training)|completed)/i';

    private const MONTHS = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];

    private const MONTH_RE = '(jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|june?|july?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)';

    public function __construct(private readonly Http $http, private readonly ExecutableFinder $finder) {}

    public function enabled(): bool
    {
        return $this->aiKey() !== '' || $this->ocrAvailable();
    }

    /**
     * @param  'bbp'|'license'  $kind
     * @return array{documentType: ?string, label: string, value: string, allDates: list<array{label: string, date: string}>}
     */
    public function read(UploadedFile $file, string $kind): array
    {
        if (! $this->enabled()) {
            throw new ExpiryDateUnreadable("Automatic date reading isn't set up. Please enter the date manually.");
        }
        $json = $this->aiKey() !== '' ? $this->askModel($file, $kind) : null;
        if (! $this->hasUsableDate($json)) {
            $found = $this->datesInText($this->ocrText($file));
            if ($found !== []) {
                $json = ['document_type' => $json['document_type'] ?? null, 'dates' => $found];
            }
        }
        if ($json === null) {
            throw new ExpiryDateUnreadable('Could not read the date from this file. Please enter it manually.');
        }

        $dates = [];
        foreach ((array) ($json['dates'] ?? []) as $d) {
            $parsed = isset($d['date']) ? $this->parseDate((string) $d['date']) : null;
            if ($parsed !== null) {
                $dates[] = ['label' => (string) ($d['label'] ?? ''), 'date' => $parsed[0], 'monthOnly' => $parsed[1]];
            }
        }
        $pick = null;
        foreach ($dates as $d) {
            if (preg_match(self::EXPIRY, $d['label'])) {
                $pick = $d;
                break;
            }
        }
        if ($pick === null) {
            // BBP training is valid for one year (OSHA): issue / completion date + 1 year.
            foreach ($dates as $d) {
                if (preg_match(self::ISSUE, $d['label'])) {
                    $pick = ['label' => $d['label'].' + 1 year', 'date' => $d['date']->addYear(), 'monthOnly' => $d['monthOnly']];
                    break;
                }
            }
        }
        if ($pick === null && $dates !== []) {
            $sorted = $dates;
            usort($sorted, fn (array $a, array $b): int => $b['date'] <=> $a['date']);
            $pick = $sorted[0];
        }
        if ($pick === null) {
            throw new ExpiryDateUnreadable('Could not find a date on this file. Please enter it manually.');
        }
        // "Expires May 2027" means valid through the end of May.
        $date = $pick['monthOnly'] ? $pick['date']->endOfMonth() : $pick['date'];

        return [
            'documentType' => isset($json['document_type']) ? (string) $json['document_type'] : null,
            'label' => $pick['label'],
            'value' => $kind === 'bbp' ? $date->format('Y-m-d') : $date->format('Y-m'),
            'allDates' => array_map(fn (array $d): array => ['label' => $d['label'], 'date' => $d['date']->format('Y-m-d')], $dates),
        ];
    }

    private function aiKey(): string
    {
        return trim((string) config('services.openrouter.api_key'));
    }

    private function ocrAvailable(): bool
    {
        return $this->finder->find('tesseract') !== null;
    }

    /** @param  array<string, mixed>|null  $json */
    private function hasUsableDate(?array $json): bool
    {
        foreach ((array) ($json['dates'] ?? []) as $d) {
            if (isset($d['date']) && $this->parseDate((string) $d['date']) !== null) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed>|null */
    private function askModel(UploadedFile $file, string $kind): ?array
    {
        $key = $this->aiKey();
        $google = (bool) preg_match('/^(AIza|AQ\.)/', $key);
        $base = $google ? 'https://generativelanguage.googleapis.com/v1beta/openai' : 'https://openrouter.ai/api/v1';
        $model = trim((string) config('services.openrouter.model')) ?: 'gemini-3.1-flash-lite';
        $model = $google ? preg_replace('#^google/#', '', $model) : (str_contains($model, '/') ? $model : 'google/'.$model);

        $mime = (string) $file->getMimeType();
        $url = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($file->getRealPath()));
        $part = $mime === 'application/pdf' && ! $google
            ? ['type' => 'file', 'file' => ['filename' => 'document.pdf', 'file_data' => $url]]
            : ['type' => 'image_url', 'image_url' => ['url' => $url]];

        try {
            $res = $this->http->withToken($key)
                ->withHeaders($google ? [] : ['HTTP-Referer' => (string) config('app.url'), 'X-Title' => 'TattooMe'])
                ->timeout(60)
                ->retry(2, 2000, throw: false)
                ->post($base.'/chat/completions', [
                    'model' => $model,
                    'temperature' => 0,
                    'max_tokens' => 1024,
                    'messages' => [['role' => 'user', 'content' => [['type' => 'text', 'text' => $this->prompt($kind)], $part]]],
                ]);
            if (! $res->successful()) {
                Log::warning('Expiry date AI request failed', ['status' => $res->status()]);

                return null;
            }
            $raw = (string) $res->json('choices.0.message.content', '');
            if (preg_match('/\{.*\}/s', $raw, $m)) {
                $json = json_decode($m[0], true);

                return is_array($json) ? $json : null;
            }
        } catch (Throwable $e) {
            Log::warning('Expiry date AI request failed: '.$e->getMessage());
        }

        return null;
    }

    private function prompt(string $kind): string
    {
        return 'Read this '.($kind === 'bbp' ? 'Bloodborne Pathogen (BBP) training certificate' : 'tattoo / body art license')." and list EVERY date printed on it.\n"
            ."Rules:\n"
            ."1. Use the label printed next to each date (e.g. \"Expiration Date\", \"Valid Through\", \"Issue Date\").\n"
            ."2. A full date (month, day and year) is written \"MM-DD-YYYY\".\n"
            ."3. A date with only a month and year (e.g. \"Expires May 2027\") is written \"Month YYYY\". Never invent a day.\n"
            ."4. Do not guess dates that are not printed.\n"
            .'Reply with JSON only: {"document_type": string, "dates": [{"label": string, "date": string}]}';
    }

    /** @return array{0: CarbonImmutable, 1: bool}|null date and "month only" */
    private function parseDate(string $s): ?array
    {
        $t = trim($s);
        $make = static fn (int $y, int $m, int $d): ?CarbonImmutable => checkdate($m, $d, $y) ? CarbonImmutable::create($y, $m, $d, 12) : null;
        $r = null;
        if (preg_match('#^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})$#', $t, $m)) {
            $r = [$make((int) $m[3], (int) $m[1], (int) $m[2]), false];
        } elseif (preg_match('#^(\d{4})-(\d{2})-(\d{2})$#', $t, $m)) {
            $r = [$make((int) $m[1], (int) $m[2], (int) $m[3]), false];
        } elseif (preg_match('#^(\d{1,2})[-/](\d{4})$#', $t, $m)) {
            $r = [$make((int) $m[2], (int) $m[1], 1), true];
        } elseif (preg_match('#^(\d{4})-(\d{1,2})$#', $t, $m)) {
            $r = [$make((int) $m[1], (int) $m[2], 1), true];
        } elseif (preg_match('#^([a-z]+)\.?,?\s+(\d{4})$#i', $t, $m)) {
            $mi = array_search(strtolower(substr($m[1], 0, 3)), self::MONTHS, true);
            $r = $mi === false ? null : [$make((int) $m[2], $mi + 1, 1), true];
        } else {
            $ts = strtotime($t);
            $r = $ts === false ? null : [CarbonImmutable::createFromTimestamp($ts)->setTime(12, 0), false];
        }

        return $r !== null && $r[0] !== null ? $r : null;
    }

    /** Dates in recognised text, labelled with the words around them ("Expiration Date: 01/28/2027"). @return list<array{label: string, date: string}> */
    private function datesInText(string $text): array
    {
        $lines = array_values(array_filter(array_map(fn (string $l): string => trim((string) preg_replace('/\s+/', ' ', $l)), preg_split('/\r?\n/', $text) ?: [])));
        $pad = static fn (int $n): string => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
        $year = static fn (string $y): int => strlen($y) === 2 ? 2000 + (int) $y : (int) $y;
        $okYear = static fn (int $y): bool => $y >= 2000 && $y <= 2100;
        $monthIndex = static fn (string $mon): int => (int) array_search(strtolower(substr($mon, 0, 3)), self::MONTHS, true) + 1;
        $mr = self::MONTH_RE;
        $patterns = [
            ['#\b(\d{1,2})[/.-](\d{1,2})[/.-](\d{4}|\d{2})\b#', fn ($m) => (int) $m[1] <= 12 && (int) $m[2] <= 31 && $okYear($year($m[3])) ? $pad((int) $m[1]).'-'.$pad((int) $m[2]).'-'.$year($m[3]) : null],
            ['#\b(\d{4})[/.-](\d{1,2})[/.-](\d{1,2})\b#', fn ($m) => $okYear((int) $m[1]) && (int) $m[2] <= 12 ? $pad((int) $m[2]).'-'.$pad((int) $m[3]).'-'.$m[1] : null],
            ["#\\b{$mr}\\.?\\s+(\\d{1,2})(?:st|nd|rd|th)?,?\\s+(\\d{4})\\b#i", fn ($m) => $okYear((int) $m[3]) ? $pad($monthIndex($m[1])).'-'.$pad((int) $m[2]).'-'.$m[3] : null],
            ["#\\b(\\d{1,2})(?:st|nd|rd|th)?\\s+{$mr}\\.?,?\\s+(\\d{4})\\b#i", fn ($m) => $okYear((int) $m[3]) ? $pad($monthIndex($m[2])).'-'.$pad((int) $m[1]).'-'.$m[3] : null],
            ["#\\b{$mr}\\.?,?\\s+(\\d{4})\\b#i", fn ($m) => $okYear((int) $m[2]) ? $m[1].' '.$m[2] : null],
            ['#(?<![\d/.-])(\d{1,2})[/-](\d{4})\b#', fn ($m) => (int) $m[1] >= 1 && (int) $m[1] <= 12 && $okYear((int) $m[2]) ? $pad((int) $m[1]).'-'.$m[2] : null],
        ];
        $out = [];
        foreach ($lines as $i => $line) {
            $taken = [];
            foreach ($patterns as [$re, $toDate]) {
                preg_match_all($re, $line, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
                foreach ($all as $match) {
                    $start = $match[0][1];
                    $end = $start + strlen($match[0][0]);
                    foreach ($taken as [$a, $b]) {
                        if ($start < $b && $end > $a) {
                            continue 2;
                        }
                    }
                    $date = $toDate(array_map(fn ($g) => $g[0], $match));
                    if ($date === null) {
                        continue;
                    }
                    $taken[] = [$start, $end];
                    $before = trim(substr($line, 0, $start));
                    $prev = $lines[$i - 1] ?? null;
                    $label = preg_match(self::EXPIRY, $before) || preg_match(self::ISSUE, $before) || $prev === null ? ($before ?: $line) : trim($prev.' '.$before);
                    $out[] = ['label' => $label, 'date' => $date];
                }
            }
        }

        return $out;
    }

    /** Page 1 of a PDF or the image, run through tesseract. */
    private function ocrText(UploadedFile $file): string
    {
        $tesseract = $this->finder->find('tesseract');
        if ($tesseract === null) {
            return '';
        }
        $dir = sys_get_temp_dir().'/tm-ocr-'.bin2hex(random_bytes(6));
        @mkdir($dir, 0700, true);
        try {
            $image = $file->getRealPath();
            if ($file->getMimeType() === 'application/pdf') {
                $pdftoppm = $this->finder->find('pdftoppm');
                if ($pdftoppm === null) {
                    return '';
                }
                (new Process([$pdftoppm, '-png', '-r', '250', '-f', '1', '-l', '1', '-singlefile', $image, $dir.'/page']))->setTimeout(30)->run();
                $image = $dir.'/page.png';
                if (! is_file($image)) {
                    return '';
                }
            }
            $p = new Process([$tesseract, $image, 'stdout', '--psm', '3', '-l', 'eng']);
            $p->setTimeout(30)->run();

            return $p->isSuccessful() ? $p->getOutput() : '';
        } catch (Throwable) {
            return '';
        } finally {
            array_map('unlink', glob($dir.'/*') ?: []);
            @rmdir($dir);
        }
    }
}
