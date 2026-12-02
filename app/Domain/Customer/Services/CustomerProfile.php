<?php

declare(strict_types=1);

namespace App\Domain\Customer\Services;

use App\Domain\Customer\Support\MediaUrls;
use App\Domain\Customer\Support\ShopTime;
use App\Models\LeadSource;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** My profile: read, update the editable fields, change or remove the photo (legacy ProfileImage folder). */
final class CustomerProfile
{
    public function __construct(private readonly MediaUrls $media) {}

    /** @return array<string, mixed> */
    public function present(User $u): array
    {
        $parts = preg_split('/\s+/', trim((string) $u->name)) ?: [];
        $lead = $u->lead_source ? trim((string) LeadSource::find($u->lead_source)?->lead_source_name) : null;
        $dob = $u->dob && $u->dob !== '0000-00-00' ? ShopTime::day($u->dob) : null;

        return [
            'id' => $u->id,
            'username' => $u->username,
            'email' => $u->email,
            'firstName' => $parts[0] ?? '',
            'lastName' => implode(' ', array_slice($parts, 1)),
            'name' => $u->name,
            'phone' => $u->phone ? preg_replace('/\D/', '', (string) $u->phone) : null,
            'state' => $u->state,
            'zipcode' => $u->zipcode,
            'sex' => $u->sex ? strtoupper((string) $u->sex) : null,
            'dob' => $dob,
            'leadSource' => $lead === 'Other' && $u->other_lead_source ? "Other — {$u->other_lead_source}" : ($lead ?: ($u->other_lead_source ?: null)),
            'avatarUrl' => $this->media->avatar($u->profile_image),
            'memberSince' => ShopTime::stamp($u->created_at),
        ];
    }

    /** @param array{firstName: string, lastName: string, state: string, zipcode: string, phone: string, sex: string} $data */
    public function update(User $u, array $data): User
    {
        $u->forceFill([
            'name' => trim("{$data['firstName']} {$data['lastName']}"),
            'state' => $data['state'],
            'zipcode' => $data['zipcode'],
            'phone' => $data['phone'],
            'sex' => ucfirst(strtolower($data['sex'])),
        ])->save();

        return $u;
    }

    public function setAvatar(User $u, UploadedFile $file): ?string
    {
        $name = time().random_int(1000, 9999).'.'.$file->extension();
        $file->storeAs('ProfileImage', $name, 'public');
        $this->deleteAvatar($u);
        $u->forceFill(['profile_image' => $name])->save();

        return $this->media->avatar($name);
    }

    public function removeAvatar(User $u): void
    {
        $this->deleteAvatar($u);
        $u->forceFill(['profile_image' => null])->save();
    }

    private function deleteAvatar(User $u): void
    {
        if ($u->profile_image) {
            Storage::disk('public')->delete('ProfileImage/'.$u->profile_image);
        }
    }
}
