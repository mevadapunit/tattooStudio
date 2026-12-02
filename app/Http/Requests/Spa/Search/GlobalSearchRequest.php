<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Search;

use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** GET /spa-api/search?q=&scope= (every signed-in role; spa.auth already checked the session). */
final class GlobalSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['required', 'string', 'max:80'],
            'scope' => ['nullable', Rule::enum(SearchScope::class)],
        ];
    }

    public function term(): SearchTerm
    {
        return SearchTerm::parse((string) $this->validated('q'));
    }

    public function scope(): SearchScope
    {
        return SearchScope::tryFrom((string) $this->validated('scope')) ?? SearchScope::All;
    }
}
