<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Knowledge\Enums\MaterialStatus;
use App\Http\Requests\Admin\SaveMaterialRequest;
use App\Models\InfoMaterial;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class InfoMaterialController
{
    public function index()
    {
        return view('admin.materials.index', ['materials' => InfoMaterial::latest('id')->paginate(12)]);
    }

    public function save(SaveMaterialRequest $request, ?InfoMaterial $material = null)
    {
        DB::transaction(function () use ($request, $material) {
            $item = $material ? InfoMaterial::lockForUpdate()->findOrFail($material->id) : new InfoMaterial;
            Gate::authorize('manage', $item);
            abort_unless($item->status === MaterialStatus::Draft, 403);
            if (! $item->exists) {
                $item->author_id = $request->user()->id;
            }
            if ($request->hasFile('attachment')) {
                $previous = $item->file_path;
                if ($previous) {
                    DB::afterCommit(fn () => Storage::disk('local')->delete($previous));
                }
                $item->file_path = $request->file('attachment')->store('materials', 'local') ?: abort(500);
            }
            $item->fill($request->safe()->except('attachment'))->save();
        });

        return back();
    }

    public function transition(InfoMaterial $material, string $status)
    {
        Gate::authorize('manage', $material);
        DB::transaction(fn () => InfoMaterial::lockForUpdate()->findOrFail($material->id)->transition(MaterialStatus::tryFrom($status) ?? abort(404)));

        return back();
    }
}
