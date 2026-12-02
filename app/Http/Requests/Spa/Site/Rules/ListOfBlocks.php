<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A JSON array (not an object) of blocks. */
final class ListOfBlocks implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value) || ! array_is_list($value)) {
            $fail('Invalid content.');
        }
    }
}
