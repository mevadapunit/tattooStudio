<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\PublicSite;

use Illuminate\Foundation\Http\FormRequest;

/**
 * GET /spa-api/public/artists (and /artists/images): `?mode=artist|image&q=&style=&subject=&placement=&zip=&miles=&page=&pageSize=`.
 * Laravel's old names (filter_type, artist_name, zip_code, distance) are still read, so old links keep working.
 */
final class ArtistSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $pick = fn (string ...$keys) => collect($keys)->map(fn ($k) => $this->query($k))->first(fn ($v) => is_string($v) && trim($v) !== '');
        $id = fn (?string $v) => is_string($v) && preg_match('/^\d{1,9}$/', $v) ? $v : null;
        $zip = trim((string) $pick('zip', 'zip_code'));
        $this->merge([
            'mode' => $this->route()?->getName() === 'spa-api.public.artists.images' || $pick('mode', 'filter_type') === 'image' ? 'image' : 'artist',
            'q' => mb_substr(trim((string) $pick('q', 'artist_name')), 0, 80),
            'style' => $id($pick('style', 'image_style')),
            'subject' => $id($pick('subject', 'image_subject')),
            'placement' => $id($pick('placement', 'image_placement')),
            'zip' => preg_match('/^\d{5}$/', $zip) ? $zip : null,
            'miles' => preg_replace('/\D/', '', (string) $pick('miles', 'distance')) ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:artist,image'],
            'q' => ['nullable', 'string', 'max:80'],
            'style' => ['nullable', 'integer'],
            'subject' => ['nullable', 'integer'],
            'placement' => ['nullable', 'integer'],
            'zip' => ['nullable', 'digits:5'],
            'miles' => ['nullable', 'in:25,50,75,100'],
            'page' => ['nullable', 'integer', 'min:1', 'max:500'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:24'],
        ];
    }

    /** @return array{mode: string, name: string, style: string, subject: string, placement: string, zip: string, miles: string, page: int, pageSize: int} */
    public function filters(): array
    {
        return [
            'mode' => (string) $this->validated('mode'),
            'name' => (string) ($this->validated('q') ?? ''),
            'style' => (string) ($this->validated('style') ?? ''),
            'subject' => (string) ($this->validated('subject') ?? ''),
            'placement' => (string) ($this->validated('placement') ?? ''),
            'zip' => (string) ($this->validated('zip') ?? ''),
            'miles' => (string) ($this->validated('miles') ?? ''),
            'page' => (int) ($this->validated('page') ?? 1),
            'pageSize' => (int) ($this->validated('pageSize') ?? 12),
        ];
    }
}
