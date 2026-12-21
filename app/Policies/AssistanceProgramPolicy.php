<?php

namespace App\Policies;

use App\Models\AssistanceProgram;
use App\Models\User;

class AssistanceProgramPolicy
{
    public function manage(User $user, AssistanceProgram $program): bool
    {
        return $user->role->name === 'admin';
    }

    public function apply(User $user, AssistanceProgram $program): bool
    {
        return $user->role->name === 'farmer';
    }
}
