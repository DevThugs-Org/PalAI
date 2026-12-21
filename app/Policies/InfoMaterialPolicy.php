<?php

namespace App\Policies;

use App\Domain\Knowledge\Enums\MaterialStatus;
use App\Models\InfoMaterial;
use App\Models\User;

class InfoMaterialPolicy
{
    public function view(User $user, InfoMaterial $material): bool
    {
        return $this->manage($user, $material) || ($user->role->name === 'farmer' && $material->status === MaterialStatus::Published);
    }

    public function manage(User $user, InfoMaterial $material): bool
    {
        return $user->role->name === 'admin';
    }
}
