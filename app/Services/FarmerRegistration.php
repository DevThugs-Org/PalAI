<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FarmerRegistration
{
    public function create(array $data): void
    {
        $data['password'] = Hash::make($data['password']);
        $data['locale'] = app()->getLocale();
        try {
            $user = DB::transaction(function () use ($data) {
                if (User::whereEmail($data['email'])->exists()) {
                    return null;
                }
                $user = new User($data);
                $user->role()->associate(Role::whereName('farmer')->sole());
                if (config('auth.enroll')) {
                    $user->email_verification_required = true;
                }
                $user->save();

                return $user;
            });
        } catch (UniqueConstraintViolationException $e) {
            if (! str_contains($e->getMessage(), 'users_email_unique') && ! str_contains($e->getMessage(), 'users.email')) {
                throw $e;
            }

            return;
        }
        if ($user?->email_verification_required) {
            DB::afterCommit(function () use ($user) {
                try {
                    event(new Registered($user));
                } catch (\Throwable) {
                    logger()->error('Verification dispatch unavailable');
                }
            });
        }
    }
}
