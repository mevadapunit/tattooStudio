<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Account;

use App\Domain\People\DTOs\AgreementSignature;
use App\Models\ArtistAgreement;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/** POST /spa-api/artist-account/agreement: the drawn signature plus "I agree". */
final class SignAgreementRequest extends FormRequest
{
    private const PNG_PREFIX = 'data:image/png;base64,';

    public function authorize(): bool
    {
        $artist = $this->artist();

        return $artist !== null && Gate::forUser($artist)->allows('sign', ArtistAgreement::class);
    }

    protected function prepareForValidation(): void
    {
        $artist = $this->artist();
        $this->merge([
            'artist_name' => trim((string) ($this->input('artist_name') ?? $artist?->name)),
            'artist_email' => strtolower(trim((string) ($this->input('artist_email') ?? $artist?->email))),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'artist_name' => ['required', 'string', 'max:255'],
            'artist_email' => ['required', 'email', 'max:255'],
            'signature' => ['required', 'string', 'max:3000000', 'starts_with:'.self::PNG_PREFIX],
            'agree' => ['required', 'accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'signature.required' => 'Please provide your signature before submitting.',
            'signature.starts_with' => 'Please draw your signature again.',
            'agree.required' => 'You must agree to the terms by checking the box.',
            'agree.accepted' => 'You must agree to the terms by checking the box.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $validator->errors()->has('signature') && $this->png() === null) {
                $validator->errors()->add('signature', 'Please draw your signature again.');
            }
        }];
    }

    public function artist(): ?User
    {
        $artist = Auth::guard('artists')->user();

        return $artist instanceof User ? $artist : null;
    }

    public function signature(): AgreementSignature
    {
        return new AgreementSignature(
            name: (string) $this->validated('artist_name'),
            email: (string) $this->validated('artist_email'),
            png: (string) $this->png(),
            ip: $this->ip(),
        );
    }

    /** The decoded PNG bytes, or null when the data URL isn't a real PNG. */
    private function png(): ?string
    {
        $data = (string) $this->input('signature');
        $bytes = base64_decode(str_replace(' ', '+', substr($data, strlen(self::PNG_PREFIX))), true);

        return $bytes !== false && str_starts_with($bytes, "\x89PNG") ? $bytes : null;
    }
}
