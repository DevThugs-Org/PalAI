<?php

namespace Database\Seeders;

use App\Domain\Membership\Enums\MembershipStatus;
use App\Models\Association;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Local demo only');
        }
        $group = Association::factory()->create();
        foreach (['admin', 'association', 'farmer'] as $role) {
            $password = Str::password(18);
            $user = User::factory()->create(['email' => $role.'@example.test', 'password' => $password, 'role_id' => Role::whereName($role)->firstOrFail()->id]);
            if ($role !== 'admin') {
                $group->members()->create(['user_id' => $user->id, 'position' => $role === 'association' ? 'officer' : 'member'])->transition(MembershipStatus::Active, $user->id);
            }
            $this->command->line($user->email.' '.$password);
        }
    }
}
