<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    public function view(User $user, Expense $expense): bool
    {
        return $user->can('view', $expense->cropSeason->farmPlot->farm);
    }

    public function update(User $user, Expense $expense): bool
    {
        return $user->can('update', $expense->cropSeason->farmPlot->farm);
    }
}
