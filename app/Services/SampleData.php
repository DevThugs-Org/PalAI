<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Finds and removes the invented records added by SampleFarmerSeeder. */
class SampleData
{
    public const OFFICERS = 'officer-%@staff.palai.test';

    public const REVIEWER = 'reviewer@staff.palai.test';

    public static function present(): bool
    {
        return self::farmerIds()->isNotEmpty();
    }

    public static function farmerIds(): Collection
    {
        return DB::table('users as u')->join('roles as r', 'r.id', '=', 'u.role_id')
            ->join('farms as f', 'f.user_id', '=', 'u.id')
            ->where('r.name', 'farmer')->where('u.phone', 'like', '+63900%')
            ->get(['u.id', 'u.email', 'u.phone', 'f.name as farm'])
            ->filter(function ($row) {
                $number = SamplePeople::number($row->email, $row->phone);

                return $number !== null && $row->farm === 'Palayan '.$number;
            })->pluck('id')->unique()->values();
    }

    /** Sample record ids by table, in the order they can be deleted. */
    private function records(): array
    {
        $ids = fn (string $table, string $column, Collection $in) => DB::table($table)->whereIn($column, $in)->pluck('id');
        $reviewer = DB::table('users')->where('email', self::REVIEWER)->pluck('id');
        $users = DB::table('users')->where('email', 'like', self::OFFICERS)->pluck('id')->merge($reviewer)->merge(self::farmerIds());
        $farms = $ids('farms', 'user_id', $users);
        $plots = $ids('farm_plots', 'farm_id', $farms);
        $seasons = $ids('crop_seasons', 'farm_plot_id', $plots);
        $assessments = $ids('disease_assessments', 'crop_season_id', $seasons);

        return [
            'advisories' => $ids('advisories', 'disease_assessment_id', $assessments),
            'disease_assessments' => $assessments,
            'income_loss_reports' => $ids('income_loss_reports', 'user_id', $users),
            'assistance_applications' => $ids('assistance_applications', 'user_id', $users),
            // Programs have no owner, so the audit entry identifies them.
            'assistance_programs' => DB::table('audit_logs')->where('action', 'ProgramCreated')->whereIn('actor_id', $reviewer)->pluck('subject_id'),
            'info_materials' => $ids('info_materials', 'author_id', $users),
            'expenses' => $ids('expenses', 'crop_season_id', $seasons),
            'harvests' => $ids('harvests', 'crop_season_id', $seasons),
            'farm_activities' => $ids('farm_activities', 'crop_season_id', $seasons),
            'crop_seasons' => $seasons,
            'farm_plots' => $plots,
            'farms' => $farms,
            'association_members' => $ids('association_members', 'user_id', $users),
            'users' => $users,
        ];
    }

    public function counts(): array
    {
        return array_filter(array_map(fn ($ids) => $ids->count(), $this->records()));
    }

    private function about(Builder $query, array $records): Builder
    {
        $types = ['User' => 'users', 'Farm' => 'farms', 'AssociationMember' => 'association_members', 'AssistanceApplication' => 'assistance_applications',
            'AssistanceProgram' => 'assistance_programs', 'IncomeLossReport' => 'income_loss_reports', 'InfoMaterial' => 'info_materials', 'DiseaseAssessment' => 'disease_assessments'];

        return $query->where(function ($query) use ($types, $records) {
            foreach ($types as $type => $table) {
                $query->orWhere(fn ($q) => $q->where('subject_type', $type)->whereIn('subject_id', $records[$table]));
            }
        });
    }

    private function guard(array $records): void
    {
        $users = $records['users'];
        $real = DB::table('assistance_applications')->whereIn('assistance_program_id', $records['assistance_programs'])->whereNotIn('user_id', $users)->exists()
            || DB::table('subscriptions')->whereIn('confirmed_by', $users)->exists()
            || DB::table('disease_assessments')->whereIn('requested_by', $users)->whereNotIn('id', $records['disease_assessments'])->exists();
        foreach (['farms', 'assistance_applications', 'income_loss_reports'] as $table) {
            $real = $real || DB::table($table)->whereIn('reviewed_by', $users)->whereNotIn('user_id', $users)->exists();
        }
        $sample = $this->about(DB::table('audit_logs'), $records)->pluck('id');
        if ($real || DB::table('audit_logs')->whereIn('actor_id', $users)->whereNotIn('id', $sample)->exists()) {
            throw new RuntimeException('A real record depends on the sample data. Nothing was removed.');
        }
    }

    public function remove(): void
    {
        $paths = DB::transaction(function () {
            $records = $this->records();
            $this->guard($records);
            $paths = DB::table('income_loss_reports')->whereIn('id', $records['income_loss_reports'])->pluck('evidence_path')
                ->merge(DB::table('info_materials')->whereIn('id', $records['info_materials'])->pluck('file_path'))
                ->merge(DB::table('disease_assessments')->whereIn('id', $records['disease_assessments'])->pluck('image_path'));
            $this->about(DB::table('audit_logs'), $records)->delete();
            DB::table('notifications')->where('notifiable_type', User::class)->whereIn('notifiable_id', $records['users'])->delete();
            DB::table('sessions')->whereIn('user_id', $records['users'])->delete();
            DB::table('password_reset_tokens')->whereIn('email', DB::table('users')->whereIn('id', $records['users'])->pluck('email'))->delete();
            foreach ($records as $table => $ids) {
                DB::table($table)->whereIn('id', $ids)->delete();
            }

            return $paths->filter()->unique()->values()->all();
        });
        Storage::disk('local')->delete($paths);
    }
}
