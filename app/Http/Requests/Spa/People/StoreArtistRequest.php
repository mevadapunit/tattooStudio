<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People;

use App\Domain\People\DTOs\NewArtistData;
use App\Domain\People\Services\AccountAvailability;
use App\Spa\SpaSession;
use Closure;

/** POST /spa-api/artists: admin / sales "Create artist" (artistCreateSchema). */
final class StoreArtistRequest extends ArtistProfileRequest
{
    public function authorize(): bool
    {
        $user = SpaSession::user();

        return $user !== null && $this->decide($this->policy()->create($user));
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['email' => strtolower(trim((string) $this->input('email'))), 'username' => trim((string) $this->input('username'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $availability = app(AccountAvailability::class);

        return parent::rules() + [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-zA-Z0-9_.]+$/', function (string $a, mixed $v, Closure $fail) use ($availability): void {
                if ($problem = $availability->usernameProblem((string) $v)) {
                    $fail($problem);
                }
            }],
            'email' => ['required', 'string', 'email', 'max:255', function (string $a, mixed $v, Closure $fail) use ($availability): void {
                if ($problem = $availability->emailProblem((string) $v)) {
                    $fail($problem);
                }
            }],
            'password' => ['nullable', 'string', 'min:8', 'max:72', function (string $a, mixed $v, Closure $fail): void {
                $v = (string) $v;
                match (true) {
                    ! preg_match('/[a-z]/', $v) => $fail('Add a lowercase letter'),
                    ! preg_match('/[A-Z]/', $v) => $fail('Add an uppercase letter'),
                    ! preg_match('/\d/', $v) => $fail('Add a number'),
                    default => null,
                };
            }],
            'requestId' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return parent::messages() + [
            'name.required' => "Enter the artist's full name",
            'name.min' => "Enter the artist's full name",
            'name.max' => 'At most 80 characters',
            'username.required' => 'At least 3 characters',
            'username.min' => 'At least 3 characters',
            'username.max' => 'At most 30 characters',
            'username.regex' => 'Letters, numbers, dots and underscores only',
            'email.required' => 'Enter a valid email address',
            'email.email' => 'Enter a valid email address',
            'email.max' => 'At most 255 characters',
            'password.min' => 'At least 8 characters',
            'password.max' => 'At most 72 characters',
        ];
    }

    public function data(): NewArtistData
    {
        return NewArtistData::fromValidated($this->validated());
    }
}
