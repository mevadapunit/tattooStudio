<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser as PdfParser;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\Settings as WordSettings;
use RuntimeException;
use DateTime;
use Exception;

class DateExtractionService
{
    protected string $apiKey;
    protected string $model;
    protected string $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/';
    protected int $minTextLength = 40;
    protected int $maxInlineBytes = 15 * 1024 * 1024;

    protected array $monthMap = [
        'january' => 1, 'jan' => 1,
        'february' => 2, 'feb' => 2,
        'march' => 3, 'mar' => 3,
        'april' => 4, 'apr' => 4,
        'may' => 5,
        'june' => 6, 'jun' => 6,
        'july' => 7, 'jul' => 7,
        'august' => 8, 'aug' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9,
        'october' => 10, 'oct' => 10,
        'november' => 11, 'nov' => 11,
        'december' => 12, 'dec' => 12,
    ];

    protected array $monthNames = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];

    // Expanded list of expiration-related keywords
    protected array $expiryKeywords = [
        'expir', 'exp', 'valid till', 'valid until', 'valid thru', 'valid through','through',
        'valid to', 'valid from', 'good thru', 'good through', 'good till',
        'validity', 'end date', 'expiration', 'expire', 'expires', 'expired',
        'renewal', 'renew', 'due date', 'validity date', 'expiry date',
        'date of expiry', 'valid through', 'valid upto', 'valid up to',
        'effective through', 'effective until', 'termination date',
        'end of validity', 'date of expiration', 'expiring on',
        'certificate expires', 'license expires', 'permit expires'
    ];

    // Expanded list of issue-related keywords
    protected array $issueKeywords = [
        'issue', 'issued', 'issuing', 'date of issue', 'issued on',
        'issuance', 'effective date', 'start date', 'begin date',
        'date issued', 'issue date', 'effective from'
    ];

    public function __construct()
    {
        // Use Google Gemini
        $this->apiKey = (string) config('services.gemini.api_key');
        $this->model = (string) config('services.gemini.model', 'gemini-2.0-flash-exp');

        if (empty($this->apiKey)) {
            throw new RuntimeException('GEMINI_API_KEY is not set in .env');
        }
    }

    public function extractDates(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        $content = match (true) {
            in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']) => $this->buildImageContent($file),
            $ext === 'pdf' => $this->buildPdfContent($file),
            in_array($ext, ['doc', 'docx']) => $this->buildWordContent($file),
            default => throw new RuntimeException("Unsupported file type: .$ext"),
        };

        $aiResponse = $this->callGemini($content);
        return $this->parseAiResponse($aiResponse);
    }

    protected function buildImageContent(UploadedFile $file): array
    {
        $mime = $file->getMimeType() ?: 'image/png';
        $base64 = base64_encode(file_get_contents($file->getRealPath()));

        return [
            ['type' => 'text', 'text' => $this->buildPrompt()],
            ['type' => 'inline_data', 'mime_type' => $mime, 'data' => $base64],
        ];
    }

    protected function buildPdfContent(UploadedFile $file): array
    {
        $text = '';

        try {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($file->getRealPath());
            $text = trim($pdf->getText());
        } catch (\Throwable $e) {
            Log::warning('PDF text extraction failed: ' . $e->getMessage());
        }

        if (mb_strlen($text) >= $this->minTextLength) {
            return [
                ['type' => 'text', 'text' => $this->buildPrompt() . "\n\nDOCUMENT TEXT:\n" . $text],
            ];
        }

        $fileSize = filesize($file->getRealPath());

        if ($fileSize > $this->maxInlineBytes) {
            Log::warning('PDF too large to send inline, falling back to extracted text only', [
                'size_bytes' => $fileSize,
            ]);

            return [
                ['type' => 'text', 'text' => $this->buildPrompt() . "\n\nDOCUMENT TEXT:\n" . $text],
            ];
        }

        $base64 = base64_encode(file_get_contents($file->getRealPath()));


        return [
            ['type' => 'text', 'text' => $this->buildPrompt()],
            ['type' => 'inline_data', 'mime_type' => 'application/pdf', 'data' => $base64],
        ];
    }

    protected function buildWordContent(UploadedFile $file): array
    {
        WordSettings::setOutputEscapingEnabled(true);

        $text = '';

        try {
            $ext = strtolower($file->getClientOriginalExtension());
            $readerType = $ext === 'docx' ? 'Word2007' : 'MsDoc';
            $phpWord = WordIOFactory::load($file->getRealPath(), $readerType);

            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if (method_exists($element, 'getText')) {
                        $text .= $element->getText() . "\n";
                    } elseif (method_exists($element, 'getElements')) {
                        foreach ($element->getElements() as $child) {
                            if (method_exists($child, 'getText')) {
                                $text .= $child->getText() . "\n";
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Word text extraction failed: ' . $e->getMessage());
        }

        return [
            ['type' => 'text', 'text' => $this->buildPrompt() . "\n\nDOCUMENT TEXT:\n" . trim($text)],
        ];
    }

    protected function buildPrompt(): string
    {
        // Build expiry keywords string for the prompt
        $expiryKeywordsList = implode(', ', $this->expiryKeywords);
        $issueKeywordsList = implode(', ', $this->issueKeywords);

        return <<<PROMPT
You are a document analysis assistant specialized in extracting dates from certificates, licenses, and official documents.

CRITICAL: You MUST carefully examine the document and find ALL dates, especially expiration dates and issue dates.

Look for these KEYWORDS and their variations (case insensitive):
EXPIRATION RELATED: {$expiryKeywordsList}
ISSUE RELATED: {$issueKeywordsList}

Common date formats you may encounter:
- MM/DD/YYYY (e.g., 05/11/2022, 5/11/2022)
- MM-DD-YYYY (e.g., 05-11-2022, 5-11-2022)
- DD/MM/YYYY (e.g., 11/05/2022)
- DD-MM-YYYY (e.g., 11-05-2022)
- Month DD, YYYY (e.g., May 11, 2022)
- DD Month YYYY (e.g., 11 May 2022)
- MMM DD, YYYY (e.g., May 11, 2022)
- DD MMM YYYY (e.g., 11 May 2022)
- Month YYYY (e.g., May 2022)
- YYYY-MM-DD (e.g., 2022-05-11)

For each date you find, identify:
1. The LABEL/TITLE as it appears in the document (e.g., "Issued", "Expires", "Date of Issue", "Valid Thru")
2. The DATE in a standardized format
3. The RAW TEXT as it appears in the document

CRITICAL RULES:
1. If you see "Expires" or any variation, that's the expiration date - extract it!
2. If you see "Issued" or any variation, that's the issue date - extract it!
3. If you see a date without a clear label, try to determine if it's an expiration or issue date
4. For dates with only month and year (e.g., "May 2022"), format as "Month YYYY" - DO NOT invent a day
5. For dates with full date (month, day, year), format as "MM-DD-YYYY"

EXAMPLES OF CORRECT EXTRACTION:
- Label: "Issued", Date: "05-11-2022", Raw: "Issued 5/11/2022"
- Label: "Expires", Date: "05-11-2023", Raw: "Expires 5/11/2023"
- Label: "Valid Thru", Date: "12-31-2024", Raw: "Valid Thru 12/31/2024"
- Label: "Date of Issue", Date: "01-15-2023", Raw: "Date of Issue: 01/15/2023"
- Label: "Expiration Date", Date: "June 2025", Raw: "Expiration Date: June 2025"

Respond with ONLY valid JSON (no markdown fences, no commentary) in exactly this shape:

{
  "document_type": "short guess at document type (e.g., Certificate, License, Bloodborne Pathogen Certificate, Tattoo License, etc.)",
  "dates": [
    {
      "label": "the exact label as it appears",
      "date": "the date in standardized format (MM-DD-YYYY or Month YYYY)",
      "raw_text": "the exact text as it appears"
    }
  ]
}

If no dates are found, return "dates": [].
PROMPT;
    }

    protected function callGemini(array $content): string
    {
        $parts = [];
        
        foreach ($content as $part) {
            if ($part['type'] === 'text') {
                $parts[] = ['text' => $part['text']];
            } elseif ($part['type'] === 'inline_data') {
                $parts[] = [
                    'inline_data' => [
                        'mime_type' => $part['mime_type'],
                        'data' => $part['data'],
                    ],
                ];
            }
        }

        $payload = [
            'contents' => [
                [
                    'parts' => $parts,
                    'role' => 'user',
                ],
            ],
            'generationConfig' => [
                'temperature' => 0,
                'maxOutputTokens' => 2048,
                'topP' => 0.95,
                'topK' => 40,
            ],
        ];

        $endpoint = $this->endpoint . $this->model . ':generateContent?key=' . $this->apiKey;

        try {
            $response = Http::timeout(120)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($endpoint, $payload);

            if ($response->failed()) {
                Log::error('Gemini API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new RuntimeException('AI request failed (' . $response->status() . '): ' . $response->body());
            }

            $json = $response->json();

            if (!isset($json['candidates'][0]['content']['parts'][0]['text'])) {
                Log::error('Unexpected Gemini response structure', [
                    'response' => $json,
                    'finish_reason' => $json['candidates'][0]['finishReason'] ?? 'unknown'
                ]);
                throw new RuntimeException('Invalid/empty response from Gemini API');
            }

            return $json['candidates'][0]['content']['parts'][0]['text'];

        } catch (\Exception $e) {
            Log::error('Gemini API exception: ' . $e->getMessage());
            throw $e;
        }
    }

    protected function parseAiResponse(string $raw): array
    {
        $cleaned = trim($raw);
        $cleaned = preg_replace('/^```json\s*|^```\s*|\s*```$/m', '', $cleaned);
        $cleaned = trim($cleaned);

        $decoded = json_decode($cleaned, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            Log::warning('Failed to parse AI response as JSON', [
                'raw' => $raw,
                'error' => json_last_error_msg(),
            ]);

            return [
                'document_type' => 'Unknown',
                'dates' => [],
                'raw_response' => $raw,
                'parse_error' => true,
            ];
        }

        $dates = $decoded['dates'] ?? [];
        foreach ($dates as &$date) {
            if (isset($date['date'])) {
                $date['date'] = $this->normalizeDate($date['date']);
            }
        }

        return [
            'document_type' => $decoded['document_type'] ?? 'Unknown',
            'dates' => $dates,
            'parse_error' => false,
        ];
    }

    protected function normalizeDate(string $dateString): string
    {
        $dateString = trim($dateString);

        if (empty($dateString)) {
            return $dateString;
        }

        // Check if it's already in MM-DD-YYYY format
        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $dateString, $matches)) {
            $month = (int)$matches[1];
            $day = (int)$matches[2];
            $year = (int)$matches[3];
            if (checkdate($month, $day, $year)) {
                return $dateString;
            }
        }

        // Try to parse as Month YYYY format
        if (preg_match('/^([A-Za-z]+)\s+(\d{4})$/', $dateString, $matches)) {
            $monthName = strtolower($matches[1]);
            if (isset($this->monthMap[$monthName])) {
                return $dateString;
            }
        }

        // Try MM/DD/YYYY
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $dateString, $matches)) {
            $month = (int)$matches[1];
            $day = (int)$matches[2];
            $year = (int)$matches[3];
            if (checkdate($month, $day, $year)) {
                return sprintf('%02d-%02d-%04d', $month, $day, $year);
            }
        }

        // Try DD/MM/YYYY
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $dateString, $matches)) {
            $day = (int)$matches[1];
            $month = (int)$matches[2];
            $year = (int)$matches[3];
            if (checkdate($month, $day, $year)) {
                return sprintf('%02d-%02d-%04d', $month, $day, $year);
            }
        }

        // Try YYYY-MM-DD
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $dateString, $matches)) {
            $year = (int)$matches[1];
            $month = (int)$matches[2];
            $day = (int)$matches[3];
            if (checkdate($month, $day, $year)) {
                return sprintf('%02d-%02d-%04d', $month, $day, $year);
            }
        }

        // Try "Month DD, YYYY" or "DD Month YYYY"
        if (preg_match('/^([A-Za-z]+)\s+(\d{1,2}),?\s+(\d{4})$/', $dateString, $matches)) {
            $monthName = strtolower($matches[1]);
            if (isset($this->monthMap[$monthName])) {
                $month = $this->monthMap[$monthName];
                $day = (int)$matches[2];
                $year = (int)$matches[3];
                if (checkdate($month, $day, $year)) {
                    return sprintf('%02d-%02d-%04d', $month, $day, $year);
                }
            }
        }

        // Try "DD Month YYYY"
        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/', $dateString, $matches)) {
            $day = (int)$matches[1];
            $monthName = strtolower($matches[2]);
            if (isset($this->monthMap[$monthName])) {
                $month = $this->monthMap[$monthName];
                $year = (int)$matches[3];
                if (checkdate($month, $day, $year)) {
                    return sprintf('%02d-%02d-%04d', $month, $day, $year);
                }
            }
        }

        // Try "Month YYYY" (no day)
        if (preg_match('/^([A-Za-z]+)\s+(\d{4})$/', $dateString, $matches)) {
            $monthName = strtolower($matches[1]);
            if (isset($this->monthMap[$monthName])) {
                $month = $this->monthMap[$monthName];
                $year = (int)$matches[2];
                // Return as "Month YYYY" format
                return $this->monthNames[$month] . ' ' . $year;
            }
        }

        // Try "MM/YYYY"
        if (preg_match('/^(\d{1,2})\/(\d{4})$/', $dateString, $matches)) {
            $month = (int)$matches[1];
            $year = (int)$matches[2];
            if ($month >= 1 && $month <= 12) {
                return $this->monthNames[$month] . ' ' . $year;
            }
        }

        // Try strtotime as last resort
        try {
            $timestamp = strtotime($dateString);
            if ($timestamp !== false) {
                $date = new DateTime(date('Y-m-d', $timestamp));
                // Check if original had a day
                $hasDay = preg_match('/\b\d{1,2}\b/', $dateString);
                if ($hasDay) {
                    return $date->format('m-d-Y');
                } else {
                    return $date->format('F Y');
                }
            }
        } catch (Exception $e) {
            // fall through
        }

        return $dateString;
    }
}