<?php

use App\Models\Role;
use App\Models\User;
use App\Services\SubscriptionBillingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(SubscriptionBillingService::class)->expire())->daily();

Artisan::command('palai:admin {email}', function () {
    $email = $this->argument('email');
    $data = validator(['email' => $email, 'password' => $this->secret('New password')], ['email' => 'required|email|max:255|unique:users', 'password' => 'required|string|min:10|max:72'])->validate();
    DB::transaction(function () use ($data) {
        $user = User::create(['name' => 'Administrator'] + $data);
        $user->assignRole(Role::whereName('admin')->firstOrFail(), null);
    });
    $this->info('Administrator created.');
});
