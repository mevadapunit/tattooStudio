<?php
namespace App\Services;

use thiagoalessio\TesseractOCR\TesseractOCR;
use Carbon\Carbon;

class CertificateOcrService
{
    public function extractDates(string $imagePath): array
    {
        try {
            if (!file_exists($imagePath)) {
                throw new \Exception("File not found: {$imagePath}");
            }

            $text = (new TesseractOCR($imagePath))
                ->lang('eng')
                ->psm(6)
                ->run();

            $normalizedText = preg_replace('/\s+/', ' ', $text);

            return [
                'raw_text' => $text,
                'issue_date' => $this->extractIssuedDate($normalizedText),
                'renew_date' => $this->extractRenewDate($normalizedText),
                'expiry_date' => $this->extractExpiryDate($normalizedText),
            ];
        } catch (\Exception $e) {
            return [
                'raw_text' => '',
                'issue_date' => null,
                'renew_date' => null,
                'expiry_date' => null,
                'error' => $e->getMessage()
            ];
        }
    }

    private function extractIssuedDate(string $text): ?string
    {
        $patterns = [
            '/(?:Issue\s*Date|Date\s*Issued|Issued)[:\s]*[^\d]*(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4})/i',
            '/(?:Issue\s*Date|Date\s*Issued|Issued)[:\s]*[^\d]*(\d{1,2}\s+\w+\s+\d{4})/i',
            '/(?:Issue\s*Date|Date\s*Issued|Issued)[:\s]*[^\d]*(\w+\s+\d{1,2},\s*\d{4})/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                return $this->parseDate($m[1]);
            }
        }
        return null;
    }

    private function extractRenewDate(string $text): ?string
    {
        $patterns = [
            '/(?:Renew\s*By|Renewal\s*Date|Renewal)[:\s]*[^\d]*(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4})/i',
            '/(?:Renew\s*By|Renewal\s*Date|Renewal)[:\s]*[^\d]*(\d{1,2}\s+\w+\s+\d{4})/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                return $this->parseDate($m[1]);
            }
        }
        return null;
    }

    private function extractExpiryDate(string $text): ?string
    {
        // First priority: Look for renewal/issue dates with keywords
        $keywordPatterns = [
            // Match "RENEW BY 20 Feb 2027" or "DATE ISSUED 20 Feb 2027"
            '/(?:RENEW\s+BY|DATE\s+ISSUED|Renew\s+By|Date\s+Issued)[:\s]*[^\d]*(\d{1,2}\s+(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\s+\d{4})/i',
            '/(?:RENEW\s+BY|DATE\s+ISSUED|Renew\s+By|Date\s+Issued)[:\s]*[^\d]*(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4})/i',
            // Original expiration patterns
            '/(?:Expir(?:es|ation)\s*(?:Date|On)|Exp\s*Date|Expiration)[:\s]*[^\d]*(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4})/i',
            '/(?:Expir(?:es|ation)\s*(?:Date|On)|Exp\s*Date|Expiration)[:\s]*[^\d]*(\d{1,2}\s+\w+\s+\d{4})/i',
            '/(?:Valid\s+(?:Until|Through)|Good\s+Through)[:\s]*[^\d]*(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4})/i',
            '/(?:Valid\s+(?:Until|Through)|Good\s+Through)[:\s]*[^\d]*(\d{1,2}\s+\w+\s+\d{4})/i',
        ];

        foreach ($keywordPatterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                return $this->parseDate($m[1]);
            }
        }

        // Second priority: Look for dates with month names (e.g., "20 Feb 2027")
        if (preg_match_all('/\b(\d{1,2}\s+(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\s+\d{4})\b/i', $text, $matches)) {
            foreach ($matches[1] as $dateStr) {
                try {
                    $date = Carbon::parse($dateStr);
                    if ($date->year >= 2000 && $date->year <= 2100) {
                        return $date->format('Y-m-d');
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
        }

        // Last resort: Look for numeric dates, but validate year range
        if (preg_match_all('/\b(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4})\b/', $text, $matches)) {
            foreach ($matches[1] as $dateStr) {
                try {
                    $date = Carbon::parse($dateStr);
                    if ($date->year >= 2000 && $date->year <= 2100) {
                        return $date->format('Y-m-d');
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
        }

        return null;
    }

    private function parseDate(string $dateStr): ?string
    {
        $dateStr = trim(preg_replace('/[^0-9a-zA-Z\/\-\s,]/', '', $dateStr));

        // First, try explicit formats
        $formats = [
            'm/d/Y', 'm-d-Y', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'Y-m-d',
            'd M Y', 'd F Y', 'M d, Y', 'F d, Y', 'F Y', 'M Y',
            'Y-m-d',  // ISO format
        ];

        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat($format, $dateStr);
                if ($date) {
                    // For month/year only, use last day of month
                    if (in_array($format, ['F Y', 'M Y', 'Y-m'])) {
                        return $date->endOfMonth()->format('Y-m-d');
                    }
                    // Validate year range
                    if ($date->year >= 2000 && $date->year <= 2100) {
                        return $date->format('Y-m-d');
                    }
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        // Fallback: Try Carbon::parse with year validation
        try {
            $date = Carbon::parse($dateStr);
            if ($date->year >= 2000 && $date->year <= 2100) {
                return $date->format('Y-m-d');
            }
        } catch (\Exception $e) {
            return null;
        }

        return null;
    }
}