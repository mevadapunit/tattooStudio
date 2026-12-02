<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\Auth\Services\PasswordInvites;
use App\Domain\Auth\Services\SessionRegistry;
use App\Domain\People\DTOs\SalesUserData;
use App\Domain\People\Enums\ActivityAction;
use App\Domain\People\Exceptions\PeopleFailure;
use App\Models\Sales;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Admin › Sales team: create (password or set-password link), edit, photo, invite and delete with
 * the sales user's artists and customers either kept (admin-managed) or reassigned.
 */
final class SalesTeam
{
    private const AVATAR_DIR = 'ProfileImage';

    public function __construct(
        private readonly ActivityLog $activity,
        private readonly SessionRegistry $sessions,
        private readonly PasswordInvites $invites,
    ) {}

    /** @return array{user: User, invited: bool} */
    public function create(SalesUserData $data): array
    {
        $user = DB::transaction(function () use ($data): User {
            $user = new User;
            $user->forceFill([
                'name' => $data->name,
                'username' => (string) $data->username,
                'email' => (string) $data->email,
                'phone' => $data->phone,
                'type' => 'sales',
                'status' => 1,
                'password' => Hash::make($data->password ?? Str::random(40)),
                'email_verified_at' => $data->password ? now() : null,
            ])->save();
            Sales::query()->create(['user_id' => $user->id, 'email' => $user->email, 'status' => 1]);

            return $user;
        });
        $invited = $data->password === null;
        if ($invited) {
            try {
                $this->invites->send($user, 'sales');
            } catch (\Throwable $e) {
                Log::warning("Sales invite for user {$user->id} not sent: ".$e->getMessage());
            }
        }
        $this->activity->record(ActivityAction::SalesCreate, ActivityLog::ARTIST, (int) $user->id);

        return ['user' => $user, 'invited' => $invited];
    }

    public function update(User $sales, SalesUserData $data): bool
    {
        $sales->forceFill(['name' => $data->name, 'phone' => $data->phone]);
        if ($data->password) {
            $sales->forceFill(['password' => Hash::make($data->password), 'failed_login_count' => 0, 'locked_until' => null]);
        }
        $sales->save();
        if ($data->password) {
            $this->sessions->revokeAll((int) $sales->id);
        }
        $this->activity->record(ActivityAction::SalesUpdate, ActivityLog::ARTIST, (int) $sales->id, ['passwordChanged' => (bool) $data->password]);

        return (bool) $data->password;
    }

    public function setAvatar(User $sales, UploadedFile $file): string
    {
        $name = time().random_int(1000, 9999).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
        Storage::disk('public')->putFileAs(self::AVATAR_DIR, $file, $name);
        $this->deleteAvatarFile($sales->profile_image);
        $sales->forceFill(['profile_image' => $name])->save();

        return asset('storage/'.self::AVATAR_DIR.'/'.$name);
    }

    public function removeAvatar(User $sales): void
    {
        $this->deleteAvatarFile($sales->profile_image);
        $sales->forceFill(['profile_image' => null])->save();
    }

    public function sendInvite(User $sales): void
    {
        $this->invites->send($sales, 'sales', true);
        $this->activity->record(ActivityAction::SalesInvite, ActivityLog::ARTIST, (int) $sales->id);
    }

    /**
     * Deletes the sales account. Their artists and customers move to `$toSalesId`, or become
     * admin-managed (created_by 0) when null.
     *
     * @return array{artists: int, target: User|null}
     */
    public function delete(User $sales, ?int $toSalesId): array
    {
        $target = null;
        if ($toSalesId !== null) {
            if ($toSalesId === (int) $sales->id) {
                throw ValidationException::withMessages(['toSalesId' => 'Choose someone else']);
            }
            $target = User::query()->where('type', 'sales')->where('status', '!=', 0)->find($toSalesId)
                ?? throw ValidationException::withMessages(['toSalesId' => 'Not available']);
        }

        $id = (int) $sales->id;
        $artists = DB::transaction(function () use ($sales, $id, $target): int {
            $moved = User::query()->where('created_by', $id)->where('type', 'artist')->update(['created_by' => $target?->id ?? 0]);
            User::query()->where('created_by', $id)->whereIn('type', ['customer', 'Walk-In'])->update(['created_by' => $target?->id ?? 0]);
            Sales::query()->where('user_id', $id)->delete();
            $this->deleteAvatarFile($sales->profile_image);
            $sales->delete();

            return $moved;
        });
        $this->sessions->revokeAll($id);
        $this->activity->record(ActivityAction::SalesDelete, ActivityLog::ARTIST, $id, ['toSalesId' => $target?->id, 'artists' => $artists, 'email' => $sales->email]);

        return ['artists' => $artists, 'target' => $target];
    }

    public function find(int $id): User
    {
        return User::query()->where('type', 'sales')->find($id) ?? throw PeopleFailure::notFound('Sales user');
    }

    private function deleteAvatarFile(?string $name): void
    {
        if ($name) {
            Storage::disk('public')->delete(self::AVATAR_DIR.'/'.$name);
        }
    }
}
