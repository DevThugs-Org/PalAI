<?php

namespace App\Policies;

use App\Models\Association;
use App\Models\User;

class AssociationPolicy
{
    public function manage(User $user, Association $association): bool
    {
        return $user->role->name === 'admin' || $user->officerAssociationId() === $association->id;
    }

    public function premium(User $user, Association $association): bool
    {
        return $this->manage($user, $association) && $association->subscribed();
    }
}
