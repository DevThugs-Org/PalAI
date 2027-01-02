<?php

use App\Models\Role;
use App\Models\User;
use App\Services\SampleData;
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

Artisan::command('palai:remove-samples', function (SampleData $samples) {
    if (! $counts = $samples->counts()) {
        $this->info('There is no sample data.');

        return 0;
    }
    $this->table(['Sample records', 'Count'], collect($counts)->map(fn ($count, $table) => [str_replace('_', ' ', $table), $count])->values());
    if (! $this->confirm('Permanently remove these sample records from '.DB::getDatabaseName().'?')) {
        $this->info('Nothing was removed.');

        return 0;
    }
    try {
        $samples->remove();
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }
    $this->info('Sample records removed.');

    return 0;
})->purpose('Remove the invented records added by SampleFarmerSeeder');
Schedule::command('auth:clear-resets')->hourly();
