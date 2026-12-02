<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Customer;

use App\Domain\Customer\DTOs\QuoteRequestData;
use App\Domain\Customer\Support\QuoteOptions;
use Illuminate\Validation\Rule;

/** Quote Now (multipart: fields + optional `referenceImage`); messages from the reference schema. */
final class StoreQuoteRequest extends CustomerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'artistId' => ['required', 'integer', 'min:1'],
            'designName' => ['required', 'string', 'max:120'],
            'size' => ['required', Rule::in(QuoteOptions::SIZES)],
            'color' => ['required', Rule::in(QuoteOptions::COLORS)],
            'ageGroup' => ['required', Rule::in(QuoteOptions::AGE_GROUPS)],
            'budget' => ['required', Rule::in(QuoteOptions::BUDGETS)],
            'whenGetTattooed' => ['required', Rule::in(QuoteOptions::TIMEFRAMES)],
            'description' => ['nullable', 'string', 'max:2000'],
            'frontBackView' => ['nullable', 'string', 'max:2000', 'regex:/^(front|back)-[a-z-]+(,(front|back)-[a-z-]+)*$/'],
            'referenceImage' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp,image/heic,image/heif,image/gif', 'max:10240'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'artistId.*' => 'Choose an artist first',
            'designName.required' => 'Give your design a name',
            'designName.max' => 'Keep the design name under 120 characters',
            'size.*' => 'Select a size',
            'color.*' => 'Select a color style',
            'ageGroup.*' => 'Select your age group',
            'budget.*' => 'Select a budget',
            'whenGetTattooed.*' => "Tell us when you'd like it done",
            'description.max' => 'Keep the description under 2000 characters',
            'frontBackView.*' => 'Pick a body area from the map.',
            'referenceImage.mimetypes' => 'Reference image must be a JPG, PNG, WEBP, HEIC or GIF image.',
            'referenceImage.max' => 'Reference image must be 10 MB or smaller.',
            'referenceImage.*' => 'Reference image must be an image.',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['designName', 'description', 'frontBackView'] as $k) {
            if (is_string($this->input($k))) {
                $this->merge([$k => trim($this->input($k))]);
            }
        }
    }

    public function data(): QuoteRequestData
    {
        $v = $this->validated();

        return new QuoteRequestData(
            artistId: (int) $v['artistId'],
            designName: $v['designName'],
            size: $v['size'],
            color: $v['color'],
            ageGroup: $v['ageGroup'],
            budget: $v['budget'],
            whenGetTattooed: $v['whenGetTattooed'],
            description: ($v['description'] ?? '') !== '' ? $v['description'] : null,
            frontBackView: ($v['frontBackView'] ?? '') !== '' ? $v['frontBackView'] : null,
            referenceImage: $this->file('referenceImage'),
        );
    }
}
