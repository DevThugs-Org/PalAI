<?php

namespace App\Http\Controllers\Farmer;

use App\Domain\Knowledge\Enums\MaterialStatus;
use App\Models\InfoMaterial;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class InfoMaterialController
{
    public function index()
    {
        return view('farmer.materials.index', ['materials' => InfoMaterial::where('status', MaterialStatus::Published)->latest('published_at')->paginate(12)]);
    }

    public function download(InfoMaterial $material)
    {
        Gate::authorize('view', $material);
        abort_unless($material->file_path, 404);

        return Storage::disk('local')->download($material->file_path);
    }
}
