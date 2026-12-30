<?php

namespace Database\Seeders;

use App\Domain\Membership\Enums\MembershipStatus;
use App\Models\Association;
use App\Models\Expense;
use App\Models\Farm;
use App\Models\Harvest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AssociationPortalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Synthetic development data only.');
        }
        $name = '[DEMO] PalAI Rice Growers';
        if (Association::where('name', $name)->exists()) {
            $this->command?->info('Demo association already exists. No records or passwords changed.');

            return;
        }
        $emails = ['portal.officer@example.test', 'portal.farmer@example.test', 'portal.applicant@example.test', 'portal.admin@example.test'];
        if (User::whereIn('email', $emails)->exists()) {
            throw new \LogicException('Demo email already in use. No records changed.');
        }
        $password = Str::password(20);
        DB::transaction(function () use ($name, $emails, $password) {
            $group = Association::create(['name' => $name, 'municipality' => 'Demo municipality', 'province' => 'Demo province', 'contact' => 'Synthetic meeting demonstration']);
            foreach ($emails as $index => $email) {
                $user = new User(['name' => ['[DEMO] Association Officer', '[DEMO] Rice Farmer', '[DEMO] Membership Applicant', '[DEMO] Administrator'][$index], 'email' => $email, 'password' => $password, 'locale' => 'en']);
                $user->role()->associate(Role::whereName($index === 3 ? 'admin' : ($index === 0 ? 'association' : 'farmer'))->firstOrFail());
                $user->save();
                if ($index === 3) {
                    continue;
                }
                $member = $group->members()->create(['user_id' => $user->id, 'position' => $index === 0 ? 'officer' : 'member']);
                if ($index < 2) {
                    $member->transition(MembershipStatus::Active, $user->id);
                }
                if ($index !== 1) {
                    continue;
                }
                $boundary = ['type' => 'Polygon', 'coordinates' => [[[122.5, 10.7], [122.501, 10.7], [122.501, 10.701], [122.5, 10.701], [122.5, 10.7]]]];
                $farm = new Farm(['user_id' => $user->id]);
                $farm->revise(['name' => '[DEMO] North Rice Field', 'area_ha' => '1.5000', 'latitude' => 10.7, 'longitude' => 122.5, 'boundary' => $boundary]);
                $farm->addPlot(['name' => '[DEMO] Plot A', 'area_ha' => '1.0000', 'boundary' => $boundary]);
                $farm->submit();
                $plot = $farm->plots()->sole();
                $season = $plot->seasons()->create(['variety' => '[DEMO] Sample rice variety', 'planted_on' => today()->subMonths(5), 'ended_on' => today()->subMonth(), 'status' => 'harvested']);
                Expense::create(['crop_season_id' => $season->id, 'category' => 'labor', 'amount_centavos' => 1500000, 'spent_on' => today()->subMonths(2), 'description' => '[DEMO] Synthetic labor expense']);
                Harvest::create(['crop_season_id' => $season->id, 'harvested_on' => today()->subMonth(), 'quantity_kg' => '3200.0000', 'price_per_kg_centavos' => 2200]);
                $current = new Farm(['user_id' => $user->id]);
                $current->revise(['name' => '[DEMO] South Rice Field', 'area_ha' => '0.7500', 'latitude' => 10.702, 'longitude' => 122.502]);
                $current->addPlot(['name' => '[DEMO] Plot B', 'area_ha' => '0.7500']);
                $current->plots()->sole()->seasons()->create(['variety' => '[DEMO] Current rice variety', 'planted_on' => today()->subDays(20), 'status' => 'active']);
            }
            // No farmer consent is pre-granted. An administrator must confirm this synthetic request.
            $group->subscriptions()->create(['plan' => '[DEMO] Manual period', 'starts_on' => today(), 'ends_on' => today()->addMonth(), 'payment_reference' => 'DEMO-'.Str::uuid(), 'price_centavos' => 100]);
        });
        $this->command?->warn('SYNTHETIC DATA ONLY. No real charges or verified enrolled hectares.');
        foreach ($emails as $email) {
            $this->command?->line($email);
        }
        $this->command?->line('One-time demo password for these new accounts: '.$password);
        $this->command?->info('Farmer must grant sharing in Profile. Use the synthetic demo administrator to confirm the demo subscription.');
    }
}
