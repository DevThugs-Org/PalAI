<?php

namespace App\Policies;

use App\Models\Farm;
use App\Models\User;

class FarmPolicy
{
    public function view(User $user, Farm $farm): bool
    {
        return Farm::visibleTo($user)->whereKey($farm->id)->exists();
    }

    public function update(User $user, Farm $farm): bool
    {
        return $user->role->name === 'farmer' && $user->id === $farm->user_id;
    }

    public function review(User $user, Farm $farm): bool
    {
        return $user->role->name === 'association' && $this->view($user, $farm);
    }
}
