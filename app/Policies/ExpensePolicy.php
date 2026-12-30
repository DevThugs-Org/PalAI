<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;
use App\Services\AssociationPortalService;

class ExpensePolicy
{
    public function view(User $user, Expense $expense): bool
    {
        return $user->role->name === 'association'
            ? app(AssociationPortalService::class)->sharedFarms($user)->whereKey($expense->cropSeason->farmPlot->farm_id)->exists()
            : $user->can('view', $expense->cropSeason->farmPlot->farm);
    }

    public function update(User $user, Expense $expense): bool
    {
        return $user->can('update', $expense->cropSeason->farmPlot->farm);
    }
}
