<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

use App\Domain\People\DTOs\MetaCredentials;

/** PUT /artists/{id}/meta: Facebook / Instagram credentials. Blank secrets keep the stored value. */
final class ArtistMetaRequest extends ArtistAccessRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'appId' => ['required', 'string', 'max:255'],
            'appSecret' => ['nullable', 'string', 'max:500'],
            'facebookPageId' => ['required', 'string', 'max:255'],
            'facebookPageName' => ['required', 'string', 'max:255'],
            'instagramAccountId' => ['required', 'string', 'max:255'],
            'instagramUsername' => ['required', 'string', 'max:255'],
            'accessToken' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'appId.required' => 'Enter the Facebook App ID',
            'facebookPageId.required' => 'Enter the Facebook Page ID',
            'facebookPageName.required' => 'Enter the Facebook Page name',
            'instagramAccountId.required' => 'Enter the Instagram Business Account ID',
            'instagramUsername.required' => 'Enter the Instagram username',
            '*.max' => 'At most :max characters',
        ];
    }

    public function credentials(): MetaCredentials
    {
        return new MetaCredentials(
            (string) $this->text('appId'),
            $this->text('appSecret'),
            (string) $this->text('facebookPageId'),
            (string) $this->text('facebookPageName'),
            (string) $this->text('instagramAccountId'),
            ltrim((string) $this->text('instagramUsername'), '@'),
            $this->text('accessToken'),
        );
    }
}
