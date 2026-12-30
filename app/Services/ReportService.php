<?php

namespace App\Services;

use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\CropSeason;
use App\Models\Farm;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReportService
{
    public function dashboard(User $user): array
    {
        $farms = Farm::visibleTo($user);

        return match ($user->role->name) {
            'admin' => ['farmers' => User::whereHas('role', fn ($q) => $q->whereName('farmer'))->count(), 'associations' => Association::count(), 'farms' => $farms->count(), 'pending' => DB::table('assistance_applications')->where('status', 'submitted')->count() + DB::table('income_loss_reports')->where('status', 'submitted')->count()],
            'association' => ['members' => AssociationMember::where('association_id', $user->officerAssociationId())->where('position', 'member')->where('status', 'active')->count(), 'pending' => AssociationMember::where('association_id', $user->officerAssociationId())->where('status', 'pending')->count() + (clone $farms)->where('status', 'submitted')->count(), 'farms' => $farms->count()],
            'farmer' => ['farms' => $farms->count(), 'seasons' => CropSeason::whereIn('farm_plot_id', DB::table('farm_plots')->select('id')->whereIn('farm_id', $farms->select('id')))->where('status', 'active')->count(), 'pending' => $farms->where('status', 'submitted')->count()]
        };
    }

    public function totals(User $user, array $filters = []): array
    {
        if ($user->role->name === 'association') {
            $group = Association::findOrFail($user->officerAssociationId());
            Gate::authorize('premium', $group);
        }
        $visible = $user->role->name === 'association' ? app(AssociationPortalService::class)->sharedFarms($user) : Farm::visibleTo($user);
        $farms = DB::table('farms as f')->whereIn('f.id', $visible->select('id'))
            ->leftJoin('association_members as m', function ($join) {
                $join->on('m.user_id', '=', 'f.user_id')->where('m.status', 'active');
            })
            ->leftJoin('associations as a', 'a.id', '=', 'm.association_id')
            ->leftJoin('farm_plots as p', 'p.farm_id', '=', 'f.id')
            ->leftJoin('crop_seasons as s', 's.farm_plot_id', '=', 'p.id')
            ->leftJoinSub(DB::table('expenses')->when($filters['from'] ?? null, fn ($q, $date) => $q->where('spent_on', '>=', $date))->when($filters['to'] ?? null, fn ($q, $date) => $q->where('spent_on', '<=', $date))->selectRaw('crop_season_id,sum(amount_centavos) as cost')->groupBy('crop_season_id'), 'e', 'e.crop_season_id', '=', 's.id')
            ->leftJoinSub(DB::table('harvests')->when($filters['from'] ?? null, fn ($q, $date) => $q->where('harvested_on', '>=', $date))->when($filters['to'] ?? null, fn ($q, $date) => $q->where('harvested_on', '<=', $date))->selectRaw('crop_season_id,sum(quantity_kg) as kg')->groupBy('crop_season_id'), 'h', 'h.crop_season_id', '=', 's.id')
            ->groupBy('a.province', 'a.municipality')->orderBy('a.municipality')
            ->selectRaw('a.province,a.municipality,count(distinct f.id) as farms,coalesce(sum(e.cost),0) as amount_centavos,coalesce(sum(h.kg),0) as quantity_kg')->get();

        return $farms->map(fn ($r) => ['municipality' => $r->municipality ? $r->municipality.', '.$r->province : __('common.unknown'), 'farms' => $r->farms, 'amount_centavos' => $r->amount_centavos, 'quantity_kg' => $r->quantity_kg])->all();
    }

    public function export(User $user, array $filters = [])
    {
        $rows = $this->totals($user, $filters);
        app(AuditLogService::class)->record('ReportExported', $user->id, $user->id, ['area' => $user->role->name, 'from' => $filters['from'] ?? null, 'to' => $filters['to'] ?? null]);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['municipality', 'farms', 'amount_centavos', 'quantity_kg'], ',', '"', '');
            foreach ($rows as $row) {
                if (preg_match('/^\s*[=+@-]/u', $row['municipality'])) {
                    $row['municipality'] = "'".$row['municipality'];
                }
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, 'palai.csv', ['Content-Type' => 'text/csv']);
    }
}
