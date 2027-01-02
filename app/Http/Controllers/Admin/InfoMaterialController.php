<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Knowledge\Enums\MaterialStatus;
use App\Http\Requests\Admin\FilterMaterialsRequest;
use App\Http\Requests\Admin\SaveMaterialRequest;
use App\Models\InfoMaterial;
use App\Services\AuditLogService;
use App\Services\EditVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class InfoMaterialController
{
    private const LANGUAGES = ['en' => 'English', 'fil' => 'Filipino', 'ceb' => 'Cebuano'];

    private function categories(): array
    {
        return InfoMaterial::distinct()->orderBy('category')->pluck('category', 'category')->all();
    }

    public function index(FilterMaterialsRequest $request)
    {
        $filters = $request->validated();
        $query = InfoMaterial::query();
        if ($request->filled('q')) {
            $term = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn ($q) => $q->whereRaw("title LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("body LIKE ? ESCAPE '!'", [$term]));
        }
        foreach (['category', 'locale'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        // Counted before the status filter, so each card shows what its link lists.
        $totals = (clone $query)->toBase()->select('status')->selectRaw('count(*) as amount')->groupBy('status')->pluck('amount', 'status')->all();
        $totals[''] = array_sum($totals);
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        $materials = $query->latest('updated_at')->latest('id')
            ->paginate(12, ['id', 'title', 'category', 'locale', 'status', 'file_path', 'updated_at'])->withQueryString();

        return view('admin.materials.index', compact('materials', 'filters', 'totals') + [
            'categories' => $this->categories(), 'languages' => self::LANGUAGES,
        ]);
    }

    public function create()
    {
        return $this->edit(new InfoMaterial);
    }

    public function edit(InfoMaterial $material)
    {
        Gate::authorize('manage', $material);

        return view('admin.materials.edit', [
            'material' => $material,
            'categories' => $material->status === MaterialStatus::Draft ? $this->categories() : [],
            'languages' => self::LANGUAGES,
        ]);
    }

    public function download(InfoMaterial $material)
    {
        Gate::authorize('view', $material);
        $disk = Storage::disk('local');
        abort_unless($material->file_path && $disk->exists($material->file_path), 404);

        return $disk->download($material->file_path, "palai-material-{$material->id}.pdf", [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'no-store, private',
        ]);
    }

    public function save(SaveMaterialRequest $request, ?InfoMaterial $material = null)
    {
        Gate::authorize('manage', $material ?? new InfoMaterial);
        $upload = $request->file('attachment');
        $path = $upload ? ($upload->store('materials', 'local') ?: abort(500)) : null;
        try {
            [$item,$changed,$previous] = DB::transaction(function () use ($request, $material, $path) {
                $item = $material ? InfoMaterial::lockForUpdate()->findOrFail($material->id) : new InfoMaterial;
                abort_unless($item->status === MaterialStatus::Draft, 403);
                EditVersion::check($item, EditVersion::MATERIAL, $request->input('version'));
                if (! $item->exists) {
                    $item->author_id = $request->user()->id;
                }
                $previous = $item->file_path;
                if ($path !== null || $request->boolean('remove_attachment')) {
                    $item->file_path = $path;
                }
                $item->fill($request->safe()->except(['attachment', 'remove_attachment']));
                $changed = app(AuditLogService::class)->persist($item, 'Material', EditVersion::MATERIAL);

                return [$item, $changed, $previous];
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }

        if ($previous && $previous !== $item->file_path) {
            DB::afterCommit(fn () => Storage::disk('local')->delete($previous));
        }

        return to_route('admin.materials.edit', $item)->with('success', __($changed ? 'admin.saved' : 'admin.unchanged'));
    }

    public function transition(InfoMaterial $material, string $status)
    {
        Gate::authorize('manage', $material);
        DB::transaction(function () use ($material, $status) {
            InfoMaterial::lockForUpdate()->findOrFail($material->id)->transition(MaterialStatus::tryFrom($status) ?? abort(404));
            app(AuditLogService::class)->record('MaterialStatusChanged', $material->id, auth()->id(), ['fields' => ['status']]);
        });

        return to_route('admin.materials.edit', $material)->with('success', __('admin.saved'));
    }
}
