<?php

declare(strict_types=1);

namespace App\Domain\People\Actions;

use App\Domain\Auth\Services\PasswordInvites;
use App\Domain\People\DTOs\CustomerData;
use App\Domain\Spa\Enums\PanelRole;
use App\Models\Customers;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Admin › Add customer. The account starts with a random password nobody knows (the legacy app
 * used password = email); a set-password invite is emailed instead when `sendInvite` is on.
 */
final class CreateCustomer
{
    public function __construct(private readonly PasswordInvites $invites) {}

    public function handle(CustomerData $data, User $actor, PanelRole $role): User
    {
        $customer = DB::transaction(function () use ($data, $actor, $role): User {
            $user = new User;
            $user->forceFill($data->profile() + [
                'username' => $data->username,
                'email' => $data->email,
                'password' => Hash::make(Str::random(40)),
                'type' => 'customer',
                'walkin' => '1',
                'status' => 1,
                'created_by' => $role === PanelRole::Admin ? 0 : $actor->id,
            ])->save();
            Customers::query()->create(['user_id' => $user->id, 'email' => $user->email, 'status' => 1]);

            return $user;
        });

        if ($data->sendInvite) {
            try {
                $this->invites->send($customer, 'customer');
            } catch (\Throwable $e) {
                Log::warning('customer invite not sent: '.$e->getMessage(), ['customer' => $customer->id]);
            }
        }

        return $customer;
    }
}
