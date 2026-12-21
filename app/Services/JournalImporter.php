<?php

namespace App\Services;

use App\Models\CropSeason;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class JournalImporter
{
    public function save(User $owner, array $entries): int
    {
        return DB::transaction(function () use ($owner, $entries) {
            $count = 0;
            $seasons = CropSeason::whereKey(array_column($entries, 'season_id'))->orderBy('id')->lockForUpdate()->with('farmPlot.farm')->get()->keyBy('id');
            foreach ($entries as $entry) {
                $s = $seasons->get($entry['season_id']);
                abort_unless($s && $owner->can('update', $s->farmPlot->farm), 403);
                $date = Carbon::createFromTimestampMs($entry['time'], config('app.timezone'));
                $row = $s->activities()->firstOrCreate(['import_key' => hash('sha256', $entry['field']."\0".$entry['time'])], ['type' => 'observation', 'growth_stage' => $entry['stage'], 'notes' => $entry['note'], 'performed_at' => $date]);
                abort_if($row->notes !== $entry['note'] || $row->growth_stage->value !== $entry['stage'], 409);
                $count += (int) $row->wasRecentlyCreated;
            }

            return $count;
        });
    }
}
