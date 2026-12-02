<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People;

use App\Domain\People\Enums\ArtistFileKind;
use Illuminate\Foundation\Http\FormRequest;

/** POST …/files/{kind} (multipart `file`, optional `expiresOn`); DELETE …/files/{kind}. */
final class ArtistFileRequest extends FormRequest
{
    use TargetsArtist;

    public function kind(): ArtistFileKind
    {
        return ArtistFileKind::from((string) $this->route('kind'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('delete')) {
            return [];
        }
        $kind = $this->kind();

        return [
            'file' => ['required', 'file', 'mimes:'.implode(',', $kind->mimes()), 'max:'.$kind->maxKb()],
            'expiresOn' => ['nullable', 'string', $kind === ArtistFileKind::License ? 'regex:/^\d{4}-(0[1-9]|1[0-2])$/' : 'date_format:Y-m-d'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $kind = $this->kind();

        return [
            'file.required' => 'Choose a file to upload.',
            'file.mimes' => match ($kind) {
                ArtistFileKind::IntroVideo => 'Use an MP4, MOV or WebM video.',
                ArtistFileKind::License, ArtistFileKind::Bbp => 'Use an image or a PDF.',
                ArtistFileKind::Cover => 'Use a JPG, PNG or WebP image for the cover.',
                default => 'Use a JPG, PNG or WebP image.',
            },
            'file.max' => sprintf('The file is too large. The limit is %d MB.', intdiv($kind->maxKb(), 1024)),
            'expiresOn.date_format' => 'Pick a valid date',
            'expiresOn.regex' => 'Pick the month and year',
        ];
    }
}
