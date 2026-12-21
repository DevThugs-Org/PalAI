<?php

namespace App\Policies;

use App\Models\IncomeLossReport;
use App\Models\User;

class IncomeLossReportPolicy
{
    public function view(User $user, IncomeLossReport $record): bool
    {
        return $this->manage($user, $record) || ($this->review($user, $record) && $record->status->value !== 'draft');
    }

    public function manage(User $user, IncomeLossReport $record): bool
    {
        return $user->role->name === 'farmer' && $record->user_id === $user->id;
    }

    public function update(User $user, IncomeLossReport $record): bool
    {
        return $this->manage($user, $record) && $record->editable();
    }

    public function review(User $user, IncomeLossReport $record): bool
    {
        return $user->role->name === 'admin';
    }
}
