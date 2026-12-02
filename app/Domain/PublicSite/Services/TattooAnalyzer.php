<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Services;

use App\Domain\PublicSite\Exceptions\PublicFormRejected;
use App\Models\Style;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * /ai-artwork/upload analyzer (ported from AiDetailsFromImageController; tattoome-next site-tools.ts): the photo is
 * shrunk in memory (800 px, WebP 70), sent to an OpenRouter vision model and matched to TattooMe's subjects,
 * placements and body placements. Nothing is stored. Each run is a paid call: limited per IP and per day.
 */
final class TattooAnalyzer
{
    public const MAX_MB = 10;

    public const PER_IP_DAY = 10;

    private const PER_DAY = 300;

    private const MODELS = [
        'google/gemini-2.0-flash-exp:free',
        'meta-llama/llama-3.2-11b-vision-instruct:free',
        'qwen/qwen2.5-vl-72b-instruct:free',
        'openai/gpt-4o-mini',
    ];

    public function __construct(private readonly RateLimiter $limiter) {}

    public function enabled(): bool
    {
        $key = config('services.openrouter.api_key');

        return is_string($key) && $key !== '';
    }

    /** @return array<string, mixed> tattoome-next TattooAnalysis */
    public function analyze(UploadedFile $image, string $ip): array
    {
        if (! $this->enabled()) {
            throw PublicFormRejected::unavailable("The tattoo analyzer isn't available right now. Please try again later.");
        }
        foreach ([['ai-analyze:ip:'.$ip, self::PER_IP_DAY, "You've used today's free analyses."], ['ai-analyze:all', self::PER_DAY, 'The analyzer is busy today. Please try again tomorrow.']] as [$key, $max, $msg]) {
            if ($this->limiter->tooManyAttempts($key, $max)) {
                throw PublicFormRejected::rateLimited($msg);
            }
        }
        [$data, $mime] = $this->shrink($image);
        $this->limiter->hit('ai-analyze:ip:'.$ip, 86_400);
        $this->limiter->hit('ai-analyze:all', 86_400);

        foreach (self::MODELS as $model) {
            $reply = $this->ask($model, base64_encode($data), $mime);
            if ($reply && isset($reply['tattoo_description'])) {
                return $this->present($reply);
            }
        }
        throw PublicFormRejected::unavailable('AI analysis service temporarily unavailable. Please try again later.');
    }

    /** @return array{0: string, 1: string} */
    private function shrink(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $img = match ($file->getMimeType()) {
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => @imagecreatefromjpeg($path),
        };
        if (! $img) {
            throw PublicFormRejected::field('image', 'Failed to process image');
        }
        $w = imagesx($img);
        if ($w > 800) {
            $h = (int) round(imagesy($img) / $w * 800);
            $small = imagecreatetruecolor(800, $h);
            imagecopyresampled($small, $img, 0, 0, 0, 0, 800, $h, $w, imagesy($img));
            imagedestroy($img);
            $img = $small;
        }
        ob_start();
        $webp = function_exists('imagewebp') && imagewebp($img, null, 70);
        if (! $webp) {
            imagejpeg($img, null, 75);
        }
        $data = (string) ob_get_clean();
        imagedestroy($img);

        return [$data, $webp ? 'image/webp' : 'image/jpeg'];
    }

    /** @return array<string, mixed>|null */
    private function ask(string $model, string $base64, string $mime): ?array
    {
        try {
            $res = Http::withHeaders(['Authorization' => 'Bearer '.config('services.openrouter.api_key'), 'HTTP-Referer' => url('/'), 'X-Title' => 'Tattoo Analyzer'])
                ->timeout(25)
                ->post('https://openrouter.ai/api/v1/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.2,
                    'max_tokens' => 1000,
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are a tattoo expert. A girl with flowers is GIRL, not cat. Respond ONLY with valid JSON.'],
                        ['role' => 'user', 'content' => [['type' => 'text', 'text' => $this->prompt()], ['type' => 'image_url', 'image_url' => ['url' => "data:{$mime};base64,{$base64}"]]]],
                    ],
                ]);
            if (! $res->successful()) {
                return null;
            }
            $raw = (string) $res->json('choices.0.message.content', '');
            if (preg_match('/\{.*\}/s', (string) preg_replace('/```(json)?/', '', $raw), $m)) {
                $json = json_decode($m[0], true);

                return is_array($json) ? $json : null;
            }
        } catch (\Throwable $e) {
            Log::warning('tattoo analyzer model failed', ['model' => $model, 'error' => $e->getMessage()]);
        }

        return null;
    }

    private function prompt(): string
    {
        $subjects = implode(', ', DB::table('subjects')->pluck('title')->all());
        $placements = implode(', ', DB::table('placements')->pluck('title')->all());

        return "You are a world-class tattoo expert. Analyze this tattoo image CAREFULLY.\n"
            ."Human figures come first: a young woman / girl = 'Girl' (never Cat or Animal); a male portrait = 'People'.\n"
            ."A girl with flowers growing from her head is 'Girl'. Use the most specific subject name.\n"
            ."Available subjects: {$subjects}\nAvailable placements: {$placements}\n"
            ."Respond with ONLY valid JSON:\n"
            .'{"tattoo_description":"Line 1: main subject. Line 2: style and placement.","matched_subject":{"name":"","match_reason":""},'
            .'"matched_placement":{"name":"","match_reason":""},"matched_body_placement":{"name":"Front Forearm (Right)","value":"front-forearm-right","match_reason":""},'
            .'"tattoo_details":{"style":"","color_scheme":"Black & Gray or Full Color","estimated_size":"Small, Medium, Large","body_part":"","subject_category":"human, animal, nature, geometric"},"confidence":0}';
    }

    /** @return array<string, mixed> */
    private function present(array $r): array
    {
        $text = fn ($v, int $max = 300) => mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, $max);
        $d = is_array($r['tattoo_details'] ?? null) ? $r['tattoo_details'] : [];
        $desc = $text($r['tattoo_description'] ?? '', 1200) ?: 'Tattoo design analyzed successfully.';
        $bodyPart = $text($d['body_part'] ?? '');
        $subjectName = $text($r['matched_subject']['name'] ?? '');
        $lower = strtolower($desc);
        if (preg_match('/girl|woman|female|lady/', $lower) && in_array(strtolower($subjectName), ['cat', 'animal', 'people'], true)) {
            $subjectName = 'Girl';
        }
        $subjects = DB::table('subjects')->pluck('title')->all();
        $placements = DB::table('placements')->pluck('title')->all();
        $subject = collect($subjects)->first(fn ($t) => strcasecmp(trim((string) $t), $subjectName) === 0);
        $search = strtolower($bodyPart ?: $text($r['matched_placement']['name'] ?? ''));
        $placement = $search === '' ? null : collect($placements)->first(fn ($t) => str_contains($search, strtolower((string) $t)) || str_contains(strtolower((string) $t), $search));
        $mapping = $bodyPart === '' ? null : DB::table('body_placement_mappings')->where('body_placement_name', 'like', '%'.addcslashes($bodyPart, '%_\\').'%')->first();
        $styleText = $text($d['style'] ?? '');
        $style = Style::query()->pluck('title')->map(fn ($t) => trim((string) $t))->first(fn ($t) => $t !== '' && stripos($styleText, $t) !== false);
        $confidence = (int) max(0, min(100, (int) ($r['confidence'] ?? 75)));

        return [
            'message' => 'Tattoo analyzed successfully',
            'description' => $desc,
            'details' => [
                'style' => $styleText ?: 'Unknown',
                'colorScheme' => $text($d['color_scheme'] ?? '') ?: 'Unknown',
                'estimatedSize' => $text($d['estimated_size'] ?? '') ?: 'Unknown',
                'bodyPart' => $bodyPart ?: 'Unknown',
                'subjectCategory' => $text($d['subject_category'] ?? '') ?: 'Unknown',
            ],
            'style' => $style,
            'subject' => $subject
                ? ['matched' => true, 'name' => trim((string) $subject), 'reason' => '✓ Matched: '.trim((string) $subject)]
                : ['matched' => false, 'name' => ucfirst($subjectName) ?: 'Unknown', 'reason' => 'New category: '.ucfirst($subjectName)],
            'placement' => $placement
                ? ['matched' => true, 'name' => (string) $placement, 'reason' => "Detected on {$placement}"]
                : ['matched' => false, 'name' => ucfirst($search) ?: 'Unknown', 'reason' => 'Placement: '.ucfirst($search)],
            'bodyPlacement' => $mapping
                ? ['matched' => true, 'name' => $mapping->body_placement_name, 'value' => $mapping->body_placement_value, 'reason' => "Tattoo on {$mapping->body_placement_name}"]
                : ['matched' => false, 'name' => ucfirst($bodyPart) ?: 'Unknown', 'value' => $bodyPart ? strtolower(str_replace(' ', '-', $bodyPart)) : null, 'reason' => "Location: {$bodyPart}"],
            'confidence' => $confidence,
        ];
    }
}
