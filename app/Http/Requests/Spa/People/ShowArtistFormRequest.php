<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People;

use Illuminate\Foundation\Http\FormRequest;

/** GET the form values of an artist (admin / sales edit) or of the signed-in artist. */
final class ShowArtistFormRequest extends FormRequest
{
    use TargetsArtist;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
