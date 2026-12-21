<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Farmer\UpdateProfileRequest;
use App\Models\User;

class FarmerController
{
    public function index()
    {
        return view('admin.farmers.index', ['items' => User::whereHas('role', fn ($q) => $q->whereName('farmer'))->with('memberships.association')->paginate(25)]);
    }

    public function update(UpdateProfileRequest $request, User $farmer)
    {
        abort_unless($farmer->role->name === 'farmer', 403);
        $farmer->update($request->validated());

        return back();
    }
}
